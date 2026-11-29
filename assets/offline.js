/**
 * Capa local-first del panel.
 *
 * - Guarda un snapshot del usuario en IndexedDB.
 * - Recalcula balances, límites, objetivos y avisos sin conexión.
 * - Envía formularios offline al service worker, que los encola y los repite
 *   automáticamente cuando vuelve la red (también con Background Sync).
 */

const SNAPSHOT_URL = '/api/offline/snapshot';
const DB_NAME = 'finances-offline';
const DB_VERSION = 1;
const STATE_STORE = 'state';
const OVERLAY_KEY = 'pendingOverlay';

const numberFormatter = new Intl.NumberFormat('es-AR', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
});

let currentSnapshot = null;
let pendingOverlay = [];
let offlineStatus = { pending: 0, synced: 0 };
let statusSequence = 0;
let syncInProgress = false;
let lastSyncError = '';

/* -------------------------------------------------------------------------- */
/* IndexedDB                                                                   */
/* -------------------------------------------------------------------------- */

function openDb() {
    return new Promise((resolve, reject) => {
        const request = indexedDB.open(DB_NAME, DB_VERSION);

        request.onupgradeneeded = () => {
            const db = request.result;
            if (!db.objectStoreNames.contains('requests')) {
                db.createObjectStore('requests', { keyPath: 'id', autoIncrement: true });
            }
            if (!db.objectStoreNames.contains(STATE_STORE)) {
                db.createObjectStore(STATE_STORE, { keyPath: 'key' });
            }
        };
        request.onsuccess = () => resolve(request.result);
        request.onerror = () => reject(request.error);
    });
}

async function readState(key) {
    if (!('indexedDB' in window)) {
        return null;
    }

    const db = await openDb();
    try {
        return await new Promise((resolve, reject) => {
            const request = db.transaction(STATE_STORE, 'readonly').objectStore(STATE_STORE).get(key);
            request.onsuccess = () => resolve(request.result?.value ?? null);
            request.onerror = () => reject(request.error);
        });
    } finally {
        db.close();
    }
}

async function writeState(key, value) {
    if (!('indexedDB' in window)) {
        return;
    }

    const db = await openDb();
    try {
        await new Promise((resolve, reject) => {
            const transaction = db.transaction(STATE_STORE, 'readwrite');
            transaction.objectStore(STATE_STORE).put({ key, value });
            transaction.oncomplete = () => resolve();
            transaction.onerror = () => reject(transaction.error);
        });
    } finally {
        db.close();
    }
}

async function queuedRequests() {
    if (!('indexedDB' in window)) {
        return [];
    }

    const db = await openDb();
    try {
        return await new Promise((resolve, reject) => {
            const request = db.transaction('requests', 'readonly').objectStore('requests').getAll();
            request.onsuccess = () => resolve(request.result || []);
            request.onerror = () => reject(request.error);
        });
    } finally {
        db.close();
    }
}

async function deleteQueuedRequest(id) {
    if (!('indexedDB' in window)) {
        return;
    }

    const db = await openDb();
    try {
        await new Promise((resolve, reject) => {
            const transaction = db.transaction('requests', 'readwrite');
            transaction.objectStore('requests').delete(id);
            transaction.oncomplete = () => resolve();
            transaction.onerror = () => reject(transaction.error);
        });
    } finally {
        db.close();
    }
}

/* -------------------------------------------------------------------------- */
/* Cálculos locales (espejo de FinanceSummaryService)                          */
/* -------------------------------------------------------------------------- */

function privacyEnabled() {
    return currentSnapshot?.user?.ocultarMontos === true;
}

function money(value) {
    if (privacyEnabled()) {
        return '****';
    }

    return numberFormatter.format(Number(value) || 0);
}

function isoDay(value) {
    return String(value || '').slice(0, 10);
}

function addDays(day, days) {
    const [year, month, date] = day.split('-').map(Number);
    const result = new Date(Date.UTC(year, month - 1, date + days));

    return result.toISOString().slice(0, 10);
}

function firstOfNextMonth(day) {
    const [year, month] = day.split('-').map(Number);

    return new Date(Date.UTC(year, month, 1)).toISOString().slice(0, 10);
}

function periodRange(periodo, today) {
    const [year] = today.split('-').map(Number);

    return matchPeriod(periodo, today, `${year}-01-01`, `${year + 1}-01-01`);
}

function limitRange(periodo, today) {
    const [year] = today.split('-').map(Number);

    return matchPeriod(periodo, today, `${year}-01-01`, `${year + 1}-01-01`);
}

function matchPeriod(periodo, today, yearStart, yearEnd) {
    if (periodo === 'dia') {
        return [today, addDays(today, 1)];
    }

    if (periodo === 'anio') {
        return [yearStart, yearEnd];
    }

    if (periodo === 'todo') {
        return [null, null];
    }

    const [year, month] = today.split('-').map(Number);
    const paddedMonth = String(month).padStart(2, '0');

    return [`${year}-${paddedMonth}-01`, firstOfNextMonth(today)];
}

function within(fecha, range) {
    const [from, to] = range;
    const day = isoDay(fecha);
    if (!day) {
        return false;
    }

    return (!from || day >= from) && (!to || day < to);
}

function buildLocalState() {
    const snapshot = currentSnapshot;
    if (!snapshot) {
        return null;
    }

    const goals = snapshot.goals.map((goal) => ({ ...goal }));
    const limits = snapshot.limits.map((limit) => ({ ...limit }));
    const notifications = snapshot.notifications.map((notification) => ({ ...notification }));
    const transactions = snapshot.transactions.map((transaction) => ({ ...transaction }));

    for (const operation of pendingOverlay) {
        if (operation.kind === 'transaction') {
            transactions.push({
                id: `offline-${operation.uuid}`,
                uuidOffline: operation.uuid,
                tipo: operation.tipo,
                monto: operation.monto,
                fecha: operation.fecha,
                descripcion: operation.descripcion,
                accountId: operation.accountId,
                accountNombre: operation.accountNombre,
                categoryId: operation.categoryId,
                categoryNombre: operation.categoryNombre,
                sincronizado: false,
                offlinePending: true,
            });
            continue;
        }

        if (operation.kind === 'goal') {
            const goal = goals.find((item) => item.id === operation.goalId);
            if (goal) {
                goal.montoActual += operation.monto;
                goal.progreso = goal.montoObjetivo > 0
                    ? Math.round((goal.montoActual / goal.montoObjetivo) * 1000) / 10
                    : 0;
            }
            continue;
        }

        if (operation.kind === 'limit') {
            const limit = limits.find((item) => item.id === operation.limitId);
            if (limit) {
                limit.activo = !limit.activo;
            }
            continue;
        }

        if (operation.kind === 'readAll') {
            notifications.forEach((notification) => {
                notification.leido = true;
            });
            continue;
        }

        if (operation.kind === 'notification') {
            const notification = notifications.find((item) => item.id === operation.notificationId);
            if (notification) {
                notification.leido = true;
            }
        }
    }

    return {
        ...snapshot,
        transactions,
        goals,
        limits,
        notifications,
        unreadNotifications: notifications.filter((notification) => !notification.leido).length,
    };
}

function summarize(state, periodo) {
    const range = periodRange(periodo, state.today);
    let ingresos = 0;
    let gastos = 0;
    let historicoIngresos = 0;
    let historicoGastos = 0;
    const gastosPorCategoria = new Map();

    for (const transaction of state.transactions) {
        const amount = Number(transaction.monto) || 0;
        if (transaction.tipo === 'ingreso') {
            historicoIngresos += amount;
        } else if (transaction.tipo === 'gasto') {
            historicoGastos += amount;
        }

        if (!within(transaction.fecha, range)) {
            continue;
        }

        if (transaction.tipo === 'ingreso') {
            ingresos += amount;
        } else if (transaction.tipo === 'gasto') {
            gastos += amount;
            const key = transaction.categoryNombre || 'Sin categoría';
            gastosPorCategoria.set(key, (gastosPorCategoria.get(key) || 0) + amount);
        }
    }

    const latest = [...state.transactions]
        .sort((a, b) => String(b.fecha || '').localeCompare(String(a.fecha || '')))
        .slice(0, 6);

    return {
        balance: ingresos - gastos,
        ingresos,
        gastos,
        historicoBalance: historicoIngresos - historicoGastos,
        gastosPorCategoria,
        latest,
    };
}

function limitSpent(state, limit) {
    const range = limitRange(limit.periodo, state.today);

    return state.transactions.reduce((total, transaction) => {
        if (transaction.tipo !== 'gasto') {
            return total;
        }
        if (limit.categoryId && transaction.categoryId !== limit.categoryId) {
            return total;
        }

        return within(transaction.fecha, range) ? total + (Number(transaction.monto) || 0) : total;
    }, 0);
}

/* -------------------------------------------------------------------------- */
/* Gráficos del panel                                                          */
/* -------------------------------------------------------------------------- */

const SVG_NS = 'http://www.w3.org/2000/svg';
const CHART_MONTHS = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
const CHART_COLORS = ['#d4af37', '#10b981', '#38bdf8', '#a78bfa', '#fb7185', '#94a3b8'];
const CHART = {
    left: 56,
    right: 16,
    top: 18,
    bottom: 32,
    width: 720,
    base: 210,
    plotWidth: 648,
    plotHeight: 190,
    donutCircumference: 263.89,
};

function compactMoney(value) {
    if (privacyEnabled()) {
        return '****';
    }

    const sign = value < 0 ? '-' : '';
    const amount = Math.abs(Number(value) || 0);
    const format = (number) => number.toFixed(1).replace('.', ',');

    if (amount >= 1000000) {
        return `${sign}$ ${format(amount / 1000000)}M`;
    }
    if (amount >= 1000) {
        return `${sign}$ ${format(amount / 1000)}k`;
    }

    return `${sign}$ ${new Intl.NumberFormat('es-AR', { maximumFractionDigits: 0 }).format(amount)}`;
}

function axisStep(value) {
    if (value <= 0) {
        return 1;
    }
    const magnitude = 10 ** Math.floor(Math.log10(value));
    const normalized = value / magnitude;
    const factor = normalized <= 1 ? 1 : normalized <= 2 ? 2 : normalized <= 5 ? 5 : 10;

    return factor * magnitude;
}

function chartMonths(today) {
    const [year, month] = today.split('-').map(Number);
    return Array.from({ length: 12 }, (unused, index) => {
        const date = new Date(Date.UTC(year, month - 1 - (11 - index), 1));
        const key = date.toISOString().slice(0, 7);
        return { key, label: CHART_MONTHS[date.getUTCMonth()] };
    });
}

function smoothChartPath(points) {
    if (!points.length) {
        return '';
    }
    let path = `M ${points[0][0]} ${points[0][1]}`;
    for (let index = 1; index < points.length; index += 1) {
        const [x0, y0] = points[index - 1];
        const [x1, y1] = points[index];
        const middle = (x1 - x0) / 2;
        path += ` C ${x0 + middle} ${y0} ${x1 - middle} ${y1} ${x1} ${y1}`;
    }
    return path;
}

function buildChartData(state) {
    const months = chartMonths(state.today);
    const totals = new Map(months.map((month) => [month.key, { ingresos: 0, gastos: 0 }]));
    let best = { label: months[0].label, neto: 0 };

    for (const transaction of state.transactions) {
        const key = isoDay(transaction.fecha).slice(0, 7);
        const bucket = totals.get(key);
        if (!bucket) {
            continue;
        }
        const amount = Number(transaction.monto) || 0;
        if (transaction.tipo === 'ingreso') {
            bucket.ingresos += amount;
        } else if (transaction.tipo === 'gasto') {
            bucket.gastos += amount;
        }
    }

    let maxValue = 1;
    let totalIngresos = 0;
    let totalGastos = 0;
    let mesesPositivos = 0;

    months.forEach((month) => {
        const values = totals.get(month.key);
        const neto = values.ingresos - values.gastos;
        totalIngresos += values.ingresos;
        totalGastos += values.gastos;
        maxValue = Math.max(maxValue, values.ingresos, values.gastos);
        if (neto > 0) {
            mesesPositivos += 1;
        }
        if (neto > best.neto) {
            best = { label: month.label, neto };
        }
    });

    const step = axisStep(maxValue / 4);
    const axisMax = Math.ceil(maxValue / step) * step;
    const grid = Array.from({ length: 5 }, (unused, index) => ({
        y: CHART.top + (index / 4) * CHART.plotHeight,
        label: compactMoney(axisMax * (1 - index / 4)),
    }));

    const points = [];
    const incomePoints = [];
    const expensePoints = [];
    months.forEach((month, index) => {
        const values = totals.get(month.key);
        const x = CHART.left + index * (CHART.plotWidth / 11);
        const yIngreso = CHART.base - (values.ingresos / axisMax) * CHART.plotHeight;
        const yGasto = CHART.base - (values.gastos / axisMax) * CHART.plotHeight;
        points.push({
            x,
            yIngreso,
            yGasto,
            label: month.label,
            ingresos: values.ingresos,
            gastos: values.gastos,
        });
        incomePoints.push([x, yIngreso]);
        expensePoints.push([x, yGasto]);
    });

    const incomePath = smoothChartPath(incomePoints);
    const expensePath = smoothChartPath(expensePoints);
    const closeArea = (path, series) => `${path} L ${series[series.length - 1][0]} ${CHART.base} L ${series[0][0]} ${CHART.base} Z`;

    return {
        grid,
        points,
        incomePath,
        expensePath,
        incomeArea: closeArea(incomePath, incomePoints),
        expenseArea: closeArea(expensePath, expensePoints),
        totalIngresos,
        totalGastos,
        promedioNeto: (totalIngresos - totalGastos) / 12,
        ratioAhorro: totalIngresos > 0 ? ((totalIngresos - totalGastos) / totalIngresos) * 100 : 0,
        mesesPositivos,
        mejorMes: best.label,
        hasData: totalIngresos > 0 || totalGastos > 0,
    };
}

function buildDonutData(state) {
    const totals = new Map();
    for (const transaction of state.transactions) {
        if (transaction.tipo !== 'gasto' || !transaction.categoryNombre) {
            continue;
        }
        const label = transaction.categoryNombre;
        totals.set(label, (totals.get(label) || 0) + (Number(transaction.monto) || 0));
    }

    const categories = [...totals.entries()]
        .map(([label, total]) => ({ label, total }))
        .filter((item) => item.total > 0)
        .sort((a, b) => b.total - a.total);
    const main = categories.slice(0, 5);
    const rest = categories.slice(5);
    if (rest.length) {
        main.push({ label: 'Otros', total: rest.reduce((sum, item) => sum + item.total, 0) });
    }

    const total = main.reduce((sum, item) => sum + item.total, 0);
    let offset = 0;
    const segments = main.map((item, index) => {
        const length = total > 0 ? (item.total / total) * CHART.donutCircumference : 0;
        const segment = {
            label: item.label,
            total: item.total,
            porcentaje: total > 0 ? Math.round((item.total / total) * 100) : 0,
            color: CHART_COLORS[index % CHART_COLORS.length],
            dash: `${length} ${CHART.donutCircumference}`,
            offset: -offset,
        };
        offset += length;
        return segment;
    });

    return { total, totalLabel: compactMoney(total), segments, hasData: total > 0 };
}

function svgElement(name, attributes = {}, text = '') {
    const element = document.createElementNS(SVG_NS, name);
    Object.entries(attributes).forEach(([key, value]) => element.setAttribute(key, String(value)));
    if (text) {
        element.textContent = text;
    }
    return element;
}

function paintLineChart(data) {
    setTextAll('[data-chart-kpi="income"]', `$ ${money(data.totalIngresos)}`);
    setTextAll('[data-chart-kpi="expense"]', `$ ${money(data.totalGastos)}`);
    setTextAll('[data-chart-kpi="average"]', `$ ${money(data.promedioNeto)}`);
    setTextAll('[data-chart-kpi="ratio"]', `${Math.round(data.ratioAhorro * 10) / 10}%`);
    setTextAll('[data-chart-best]', data.mejorMes);
    setTextAll('[data-chart-positive]', String(data.mesesPositivos));

    document.querySelectorAll('[data-chart-kpi="ratio"]').forEach((element) => {
        element.classList.toggle('text-danger', data.ratioAhorro < 0);
        element.classList.toggle('text-info', data.ratioAhorro >= 0);
    });

    const grid = document.querySelector('[data-chart-grid]');
    if (grid) {
        grid.replaceChildren(...data.grid.flatMap((line) => [
            svgElement('line', { x1: CHART.left, y1: line.y, x2: CHART.width - CHART.right, y2: line.y }),
            svgElement('text', { x: CHART.left - 10, y: line.y + 3, 'text-anchor': 'end' }, line.label),
        ]));
    }

    const labels = document.querySelector('[data-chart-x-labels]');
    if (labels) {
        labels.replaceChildren(...data.points.map((point) => svgElement(
            'text',
            { x: point.x, y: 234, 'text-anchor': 'middle' },
            point.label,
        )));
    }

    for (const [series, path, area] of [
        ['income', data.incomePath, data.incomeArea],
        ['expense', data.expensePath, data.expenseArea],
    ]) {
        const line = document.querySelector(`[data-chart-line="${series}"]`);
        if (line) {
            line.setAttribute('d', path);
        }
        const fill = document.querySelector(`[data-chart-area="${series}"]`);
        if (fill) {
            fill.setAttribute('d', area);
        }

        const group = document.querySelector(`[data-chart-dots="${series}"]`);
        if (group) {
            group.replaceChildren(...data.points.map((point) => {
                const y = series === 'income' ? point.yIngreso : point.yGasto;
                const amount = series === 'income' ? point.ingresos : point.gastos;
                const circle = svgElement('circle', {
                    cx: point.x,
                    cy: y,
                    r: series === 'income' ? 3.5 : 3,
                });
                circle.append(svgElement('title', {}, `${point.label} · ${series === 'income' ? 'ingresos' : 'gastos'} $ ${money(amount)}`));
                return circle;
            }));
        }
    }

    const empty = document.querySelector('.finance-chart-empty');
    if (empty) {
        empty.hidden = data.hasData;
    }
}

function paintDonut(data) {
    setTextAll('[data-donut-total]', data.totalLabel);

    const segments = document.querySelector('[data-donut-segments]');
    if (segments) {
        segments.replaceChildren(...data.segments.map((segment) => {
            const circle = svgElement('circle', {
                cx: 60,
                cy: 60,
                r: 42,
                class: 'finance-donut-segment',
                stroke: segment.color,
                'stroke-dasharray': segment.dash,
                'stroke-dashoffset': segment.offset,
                transform: 'rotate(-90 60 60)',
            });
            circle.append(svgElement('title', {}, `${segment.label}: ${segment.porcentaje}% · $ ${money(segment.total)}`));
            return circle;
        }));
    }

    const legend = document.querySelector('[data-donut-legend]');
    if (!legend) {
        return;
    }
    if (!data.segments.length) {
        const message = document.createElement('span');
        message.className = 'text-white-50';
        message.style.fontSize = '0.8rem';
        message.textContent = 'Sin gastos con categoría todavía.';
        legend.replaceChildren(message);
        return;
    }

    legend.replaceChildren(...data.segments.map((segment) => {
        const row = document.createElement('div');
        row.className = 'finance-donut-legend-row';
        const dot = document.createElement('i');
        dot.className = 'legend-dot';
        dot.style.setProperty('--legend-color', segment.color);
        const label = document.createElement('span');
        label.className = 'text-truncate';
        label.textContent = segment.label;
        const percent = document.createElement('strong');
        percent.className = 'ms-auto';
        percent.textContent = `${segment.porcentaje}%`;
        row.append(dot, label, percent);
        return row;
    }));
}

function paintCharts(state) {
    if (!document.querySelector('[data-finance-charts]')) {
        return;
    }
    paintLineChart(buildChartData(state));
    paintDonut(buildDonutData(state));
}

/* -------------------------------------------------------------------------- */
/* Pintado del panel                                                           */
/* -------------------------------------------------------------------------- */

function setTextAll(selector, text) {
    document.querySelectorAll(selector).forEach((element) => {
        element.textContent = text;
    });
}

function pendingRow(transaction, state) {
    const row = document.createElement('tr');
    row.className = 'offline-pending-row table-warning';

    const date = document.createElement('td');
    date.dataset.label = 'Fecha';
    date.className = 'text-white-50';
    const parsed = new Date(transaction.fecha);
    date.textContent = Number.isNaN(parsed.getTime())
        ? 'Pendiente'
        : new Intl.DateTimeFormat('es-AR', { dateStyle: 'short', timeStyle: 'short' }).format(parsed);

    const movement = document.createElement('td');
    movement.dataset.label = 'Movimiento';
    const title = document.createElement('div');
    title.className = 'fw-semibold';
    title.textContent = transaction.descripcion || transaction.categoryNombre || 'Sin descripción';
    const detail = document.createElement('small');
    detail.className = 'text-white-50';
    detail.textContent = `${transaction.tipo || 'movimiento'} · pendiente de sincronización`;
    movement.append(title, detail);

    const account = document.createElement('td');
    account.dataset.label = 'Cuenta';
    account.className = 'text-white-50';
    account.textContent = transaction.accountNombre
        || state.accounts.find((item) => item.id === transaction.accountId)?.nombre
        || '—';

    const amount = document.createElement('td');
    amount.dataset.label = 'Monto';
    amount.className = `text-end fw-bold ${
        transaction.tipo === 'ingreso' ? 'text-success' : transaction.tipo === 'gasto' ? 'text-danger' : 'text-info'
    }`;
    const sign = transaction.tipo === 'ingreso' ? '+' : transaction.tipo === 'gasto' ? '-' : '';
    amount.textContent = `${sign} $ ${money(transaction.monto)}`;

    row.append(date, movement, account, amount);

    return row;
}

function applySnapshot() {
    const state = buildLocalState();
    if (!state || document.body.dataset.financesApp !== 'true') {
        return;
    }

    const parameters = new URLSearchParams(window.location.search);
    const periodo = parameters.get('periodo') || 'mes';
    const summary = summarize(state, periodo);

    setTextAll('[data-home-stat="balance"]', `$ ${money(summary.balance)}`);
    setTextAll('[data-home-stat="ingresos"]', `+ $ ${money(summary.ingresos)}`);
    setTextAll('[data-home-stat="gastos"]', `- $ ${money(summary.gastos)}`);
    setTextAll('[data-home-historic]', `Acumulado histórico: $ ${money(summary.historicoBalance)}`);
    paintCharts(state);

    const unread = state.unreadNotifications;
    setTextAll('[data-notification-badge]', String(unread));
    document.querySelectorAll('[data-notification-badge]').forEach((element) => {
        element.hidden = unread === 0;
    });

    const strip = document.querySelector('.notification-strip');
    if (strip) {
        strip.hidden = unread === 0;
        setTextAll(
            '[data-notification-strip]',
            `Tenés ${unread} aviso${unread === 1 ? '' : 's'} sin leer`,
        );
    }

    document.querySelectorAll('[data-limit-id]').forEach((element) => {
        const limit = state.limits.find((item) => item.id === Number(element.dataset.limitId));
        if (!limit) {
            return;
        }

        const spent = limitSpent(state, limit);
        const percent = limit.montoLimite > 0 ? Math.round((spent / limit.montoLimite) * 1000) / 10 : 0;
        const percentElement = element.querySelector('[data-limit-percent]');
        const bar = element.querySelector('[data-limit-progress]');
        const spentElement = element.querySelector('[data-limit-spent]');

        if (percentElement) {
            percentElement.textContent = `${percent}%`;
        }
        if (bar) {
            bar.style.width = `${Math.min(100, percent)}%`;
            bar.setAttribute('aria-valuenow', String(percent));
        }
        if (spentElement) {
            spentElement.textContent = `$ ${money(spent)} de $ ${money(limit.montoLimite)}`;
        }
    });

    document.querySelectorAll('[data-goal-id]').forEach((element) => {
        const goal = state.goals.find((item) => item.id === Number(element.dataset.goalId));
        if (!goal) {
            return;
        }

        const percent = goal.montoObjetivo > 0
            ? Math.round((goal.montoActual / goal.montoObjetivo) * 1000) / 10
            : 0;
        const percentElement = element.querySelector('[data-goal-percent]');
        const bar = element.querySelector('[data-goal-progress]');
        const amountElement = element.querySelector('[data-goal-amount]');

        if (percentElement) {
            percentElement.textContent = `${percent}%`;
        }
        if (bar) {
            bar.style.width = `${Math.min(100, percent)}%`;
            bar.setAttribute('aria-valuenow', String(percent));
        }
        if (amountElement) {
            amountElement.textContent = `$ ${money(goal.montoActual)} de $ ${money(goal.montoObjetivo)}`;
        }
    });

    const list = document.querySelector('[data-transaction-list]');
    if (list) {
        list.querySelectorAll('.offline-pending-row').forEach((row) => row.remove());
        state.transactions
            .filter((transaction) => transaction.offlinePending)
            .slice(0, 6)
            .forEach((transaction) => list.prepend(pendingRow(transaction, state)));
    }

    document.querySelectorAll('.period-tab').forEach((tab) => {
        const tabPeriod = new URL(tab.href, window.location.href).searchParams.get('periodo') || 'mes';
        tab.classList.toggle('active', tabPeriod === periodo);
    });
}

/* -------------------------------------------------------------------------- */
/* Sincronización y banner                                                     */
/* -------------------------------------------------------------------------- */

function updateBanner() {
    const banner = document.getElementById('offlineBanner');
    const text = document.getElementById('offlineBannerText');
    const button = document.getElementById('offlineSyncBtn');
    if (!banner || !text) {
        return;
    }

    const pending = offlineStatus.pending;
    let message = '';

    if (!navigator.onLine) {
        message = pending > 0
            ? `Sin conexión · ${pending} cambio${pending === 1 ? '' : 's'} guardado${pending === 1 ? '' : 's'} en este dispositivo.`
            : 'Sin conexión · estás viendo los últimos datos guardados en este dispositivo.';
    } else if (syncInProgress) {
        message = `Sincronizando ${pending} cambio${pending === 1 ? '' : 's'}…`;
    } else if (pending > 0) {
        message = lastSyncError
            ? `${pending} cambio${pending === 1 ? '' : 's'} pendiente${pending === 1 ? '' : 's'} de sincronización. ${lastSyncError}`
            : `${pending} cambio${pending === 1 ? '' : 's'} pendiente${pending === 1 ? '' : 's'} de sincronización.`;
    }

    banner.hidden = !message;
    text.textContent = message;
    if (button) {
        button.hidden = pending === 0 || !navigator.onLine || syncInProgress;
        button.disabled = syncInProgress;
        button.innerHTML = syncInProgress
            ? '<span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span> Sincronizando'
            : '<i class="bi bi-arrow-repeat me-1" aria-hidden="true"></i> Sincronizar';
    }
}

async function refreshSnapshot() {
    if (!navigator.onLine || document.body.dataset.financesApp !== 'true') {
        return;
    }

    try {
        const response = await fetch(SNAPSHOT_URL, {
            credentials: 'same-origin',
            headers: { Accept: 'application/json' },
        });
        if (!response.ok) {
            return;
        }

        currentSnapshot = await response.json();
        await writeState('snapshot', currentSnapshot);
        applySnapshot();
    } catch (error) {
        // Se conserva el snapshot anterior; la app sigue funcionando offline.
    }
}

const SYNC_CONFIRMED_PREFIXES = ['/movimientos/', '/limites/', '/ahorros/', '/notificaciones'];

async function syncPendingFromClient() {
    if (!navigator.onLine || syncInProgress) {
        return;
    }

    syncInProgress = true;
    lastSyncError = '';
    updateBanner();

    try {
        const items = await queuedRequests();
        let synced = 0;

        for (const item of items) {
            try {
                // El origen guardado puede ser otro (ngrok, http/https, otro
                // puerto). Replay siempre contra el origen actual para que la
                // sesión y las cookies del usuario sigan siendo válidas.
                const source = new URL(item.url, window.location.href);
                const replayUrl = new URL(source.pathname + source.search, window.location.href);

                const headers = new Headers({ Accept: 'application/json, text/html;q=0.9, */*;q=0.8' });
                headers.set('X-Finance-Replay', '1');
                let body = item.body || null;
                if (body && item.headers?.['content-type']) {
                    headers.set('Content-Type', item.headers['content-type']);
                }

                if (item.fields) {
                    headers.delete('content-type');
                    const formData = new FormData();
                    for (const field of item.fields) {
                        // El replay se autentica con X-Finance-Replay; el token
                        // original sería un campo extra y invalidaría el formulario.
                        if (field.name === '_token' || field.name.endsWith('[_token]')) {
                            continue;
                        }
                        formData.append(field.name, field.value ?? '');
                    }
                    body = formData;
                }

                const response = await fetch(replayUrl.href, {
                    method: item.method,
                    headers,
                    body,
                    credentials: 'same-origin',
                });

                const needsConfirmation = SYNC_CONFIRMED_PREFIXES.some((prefix) =>
                    replayUrl.pathname.startsWith(prefix),
                );
                if (!response.ok || (needsConfirmation && response.headers.get('X-Finance-Saved') !== '1')) {
                    throw new Error(`Replay rechazado (${response.status})`);
                }

                await deleteQueuedRequest(item.id);
                synced += 1;
            } catch (error) {
                lastSyncError = 'No se pudo sincronizar. Se reintentará automáticamente.';
                break;
            }
        }

        const remaining = await queuedRequests();
        if (0 === remaining.length && pendingOverlay.length > 0) {
            pendingOverlay = [];
            await writeState(OVERLAY_KEY, pendingOverlay);
        }

        if (synced > 0) {
            await refreshSnapshot();
            applySnapshot();
        }

        offlineStatus.synced = synced;
        offlineStatus.pending = Math.max(0, offlineStatus.pending - synced);
        await requestPendingCount();
    } finally {
        syncInProgress = false;
        updateBanner();
    }
}

function requestSync() {
    lastSyncError = '';
    void syncPendingFromClient();
}

async function requestPendingCount() {
    const controller = navigator.serviceWorker?.controller;
    if (!controller) {
        return;
    }

    statusSequence += 1;
    controller.postMessage({ type: 'PENDING_COUNT', requestId: statusSequence });
}

async function handleServiceWorkerMessage(event) {
    const message = event.data || {};
    if (message.type !== 'FINANCES_OFFLINE_STATUS') {
        return;
    }

    // Evita que una respuesta vieja a PENDING_COUNT pise un cambio recién encolado.
    const requestId = message.requestId ?? Number.MAX_SAFE_INTEGER;
    if (requestId !== Number.MAX_SAFE_INTEGER && requestId < statusSequence) {
        return;
    }

    offlineStatus = { pending: message.pending || 0, synced: message.synced || 0 };
    updateBanner();

    if (message.cleared) {
        pendingOverlay = [];
        currentSnapshot = null;
        await writeState(OVERLAY_KEY, []);
        return;
    }

    if (offlineStatus.pending === 0 && pendingOverlay.length > 0 && navigator.onLine) {
        pendingOverlay = [];
        await writeState(OVERLAY_KEY, []);
        applySnapshot();
        await refreshSnapshot();
    }
}

/* -------------------------------------------------------------------------- */
/* Formularios offline                                                         */
/* -------------------------------------------------------------------------- */

function parseAmount(value) {
    let raw = String(value ?? '').trim().replace(/\s+/g, '');
    if (!raw) {
        return 0;
    }

    if (raw.includes(',')) {
        raw = raw.replace(/\./g, '').replace(',', '.');
    } else if (/^\d{1,3}(\.\d{3})+$/.test(raw)) {
        raw = raw.replace(/\./g, '');
    }

    const amount = Number(raw);

    return Number.isFinite(amount) ? amount : 0;
}

function uuid() {
    return globalThis.crypto?.randomUUID?.() || `offline-${Date.now()}-${Math.random().toString(16).slice(2)}`;
}

function buildOperation(form, action, formData) {
    const path = action.pathname;

    if (path === '/movimientos/nuevo') {
        const amount = parseAmount(formData.get('transaction[monto]'));
        if (amount <= 0) {
            return null;
        }

        const accountId = Number(formData.get('transaction[account]')) || null;
        const categoryId = Number(formData.get('transaction[category]')) || null;
        const rawDate = String(formData.get('transaction[fecha]') || '');
        const parsedDate = rawDate ? new Date(rawDate) : new Date();

        return {
            kind: 'transaction',
            uuid: uuid(),
            tipo: String(formData.get('transaction[tipo]') || 'gasto'),
            monto: amount,
            fecha: Number.isNaN(parsedDate.getTime()) ? new Date().toISOString() : parsedDate.toISOString(),
            descripcion: String(formData.get('transaction[descripcion]') || ''),
            accountId,
            accountNombre: currentSnapshot?.accounts.find((item) => item.id === accountId)?.nombre || '',
            categoryId,
            categoryNombre: currentSnapshot?.categories.find((item) => item.id === categoryId)?.nombre || '',
        };
    }

    const goalMatch = path.match(/^\/ahorros\/(\d+)\/aportar$/);
    if (goalMatch) {
        const amount = parseAmount(formData.get('monto'));
        return amount > 0 ? { kind: 'goal', goalId: Number(goalMatch[1]), monto: amount } : null;
    }

    const limitMatch = path.match(/^\/limites\/(\d+)\/estado$/);
    if (limitMatch) {
        return { kind: 'limit', limitId: Number(limitMatch[1]) };
    }

    if (path === '/notificaciones/leer-todas') {
        return { kind: 'readAll' };
    }

    const notificationMatch = path.match(/^\/notificaciones\/(\d+)\/leer$/);
    if (notificationMatch) {
        return { kind: 'notification', notificationId: Number(notificationMatch[1]) };
    }

    return { kind: 'generic', path };
}

async function onSubmit(event) {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || document.body.dataset.financesApp !== 'true') {
        return;
    }
    if (navigator.onLine) {
        return;
    }

    const action = new URL(form.action || window.location.href, window.location.href);
    if (action.origin !== window.location.origin || action.pathname.startsWith('/admin')) {
        return;
    }
    if (['/login', '/logout', '/register', '/registro'].includes(action.pathname)) {
        return;
    }

    event.preventDefault();

    const formData = new FormData(form);
    if (event.submitter?.name) {
        formData.append(event.submitter.name, event.submitter.value);
    }

    try {
        const response = await fetch(action.href, {
            method: (form.method || 'post').toUpperCase(),
            body: formData,
            credentials: 'same-origin',
            headers: { 'X-Finance-Offline': '1' },
        });

        if (response.status !== 202) {
            form.submit();
            return;
        }

        const operation = buildOperation(form, action, formData);
        if (operation) {
            pendingOverlay.push(operation);
            await writeState(OVERLAY_KEY, pendingOverlay);
            applySnapshot();
        }

        // El service worker es la fuente de verdad del contador: sumar aquí
        // también duplicaba el número cuando llegaba su mensaje de estado.
        await requestPendingCount();
        updateBanner();

        if (form.id === 'quickTransactionForm') {
            globalThis.bootstrap?.Modal?.getOrCreateInstance(document.getElementById('transactionModal'))?.hide();
            form.reset();
        }
    } catch (error) {
        // Si el SW no está disponible, se permite el envío normal para que el
        // navegador muestre su pantalla de "sin conexión".
        form.submit();
    }
}

function onClick(event) {
    const syncButton = event.target.closest?.('#offlineSyncBtn');
    if (syncButton) {
        requestSync();
        return;
    }

    const periodTab = event.target.closest?.('.period-tab');
    if (periodTab && !navigator.onLine && document.body.dataset.financesApp === 'true') {
        event.preventDefault();
        const periodo = new URL(periodTab.href, window.location.href).searchParams.get('periodo') || 'mes';
        const url = new URL(window.location.href);
        url.searchParams.set('periodo', periodo);
        window.history.replaceState({}, '', url);
        applySnapshot();
    }
}

/* -------------------------------------------------------------------------- */
/* Arranque                                                                    */
/* -------------------------------------------------------------------------- */

async function initialize() {
    pendingOverlay = (await readState(OVERLAY_KEY)) || [];
    currentSnapshot = await readState('snapshot');
    applySnapshot();
    updateBanner();
    await refreshSnapshot();
    await requestPendingCount();
}

document.addEventListener('submit', onSubmit, true);
document.addEventListener('click', onClick);
function onAppPageReady() {
    void initialize();
    if (navigator.onLine) {
        requestSync();
    }
}

document.addEventListener('turbo:load', onAppPageReady);
window.addEventListener('pageshow', onAppPageReady);
window.addEventListener('online', () => {
    updateBanner();
    refreshSnapshot();
    requestSync();
});
window.addEventListener('offline', updateBanner);
document.addEventListener('visibilitychange', () => {
    if (!document.hidden && navigator.onLine && offlineStatus.pending > 0) {
        requestSync();
    }
});

if ('serviceWorker' in navigator) {
    navigator.serviceWorker.addEventListener('message', handleServiceWorkerMessage);
    navigator.serviceWorker.ready.then(requestPendingCount).catch(() => {});
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initialize, { once: true });
} else {
    initialize();
}

window.setInterval(() => {
    refreshSnapshot();
    requestPendingCount();
    if (navigator.onLine) {
        requestSync();
    }
}, 5 * 60 * 1000);
