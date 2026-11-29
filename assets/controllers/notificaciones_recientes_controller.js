import { Controller } from '@hotwired/stimulus';

/**
 * Carga las últimas notificaciones del usuario por AJAX y las renderiza
 * dentro del dropdown de la campanita del topbar. Bootstrap (vía
 * data-bs-toggle="dropdown") se encarga de abrir y cerrar el dropdown;
 * este controller solo llena el contenido la primera vez que se abre.
 */
export default class extends Controller {
    static targets = ['list', 'toggleBtn'];

    connect() {
        this.loaded = false;
        this.load();
    }

    /**
     * Se ejecuta al hacer clic en la campanita. Evita el scroll de href="#"
     * y deja que Bootstrap abra/cierre el dropdown normalmente.
     */
    onTriggerClick(event) {
        event.preventDefault();
    }

    async load() {
        try {
            const response = await fetch(this.element.dataset.notificacionesRecientesUrl, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
            });

            if (!response.ok) {
                throw new Error(`No se pudieron cargar las notificaciones (${response.status}).`);
            }

            const data = await response.json();
            this.render(data.items ?? []);
        } catch (error) {
            console.error('Notificaciones recientes:', error);
            this.render([]);
        }
    }

    render(items) {
        const list = this.listTarget;
        list.innerHTML = '';

        if (items.length === 0) {
            list.insertAdjacentHTML(
                'beforeend',
                '<div class="dropdown-item-text text-white-50 small text-center py-3">Sin notificaciones recientes.</div>'
            );
            return;
        }

        for (const n of items) {
            const unreadClass = n.leido ? '' : 'notification-unread';
            const badgeHtml = n.leido
                ? ''
                : '<span class="badge rounded-pill bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25 ms-1" style="font-size: 0.62rem;">Nueva</span>';

            list.insertAdjacentHTML(
                'beforeend',
                `<a href="${n.url}" class="dropdown-item d-flex gap-2 p-2 ${unreadClass}" style="text-decoration: none; border-radius: 0.5rem;">
                    <span class="icon-tile ${n.tipo}" style="width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        <i class="${n.tipoIcon} fs-6" aria-hidden="true"></i>
                    </span>
                    <div class="min-width-0 flex-grow-1">
                        <div class="d-flex justify-content-between align-items-start mb-1">
                            <h6 class="mb-0 text-white small">${this.escapeHtml(n.titulo)}</h6>
                            <small class="text-white-50">${this.escapeHtml(n.createdAt)}</small>
                        </div>
                        <div class="text-white-50 small" style="white-space: pre-wrap;">${this.escapeHtml(n.mensaje)}</div>
                        <span class="badge rounded-pill bg-dark border border-secondary text-white-50" style="font-size: 0.62rem;">${this.escapeHtml(n.tipoLabel)}</span>${badgeHtml}
                    </div>
                </a>`
            );
        }
    }

    escapeHtml(unsafe) {
        if (unsafe === null || unsafe === undefined) {
            return '';
        }
        return String(unsafe)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }
}
