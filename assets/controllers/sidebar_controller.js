import { Controller } from '@hotwired/stimulus';

/**
 * Navegación por teclado del sidebar y apertura segura de sus modales.
 * Las flechas recorren los ítems; Enter/Espacio activa el destino.
 */
export default class extends Controller {
    connect() {
        this.items().forEach((item, index) => {
            item.setAttribute('tabindex', index === 0 ? '0' : '-1');
        });
    }

    onClick(event) {
        const item = event.target.closest('[data-sidebar-item]');
        if (!item) {
            return;
        }

        const offcanvas = document.getElementById('mobileSidebar');
        if (offcanvas?.classList.contains('show') && window.bootstrap) {
            // Cierra el menú sin cancelar la navegación del enlace.
            window.bootstrap.Offcanvas.getOrCreateInstance(offcanvas).hide();
        }
    }

    onKeydown(event) {
        const items = this.items();
        if (items.length === 0) {
            return;
        }

        const current = event.target.closest('[data-sidebar-item]');
        if (!current) {
            return;
        }

        const index = items.indexOf(current);
        if (index < 0) {
            return;
        }

        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            const delta = event.key === 'ArrowDown' ? 1 : -1;
            const next = (index + delta + items.length) % items.length;
            this.focusItem(items, next);
            return;
        }

        if (event.key === 'Home' || event.key === 'End') {
            event.preventDefault();
            this.focusItem(items, event.key === 'Home' ? 0 : items.length - 1);
            return;
        }

        if (event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();

            const modalId = current.dataset.sidebarModalTarget;
            if (modalId) {
                this.openModal(modalId);
            } else {
                // Fuerza la navegación/acción real: enlaces, atajos y botones
                // siguen respondiendo aunque Turbo o el data-API no lo hagan.
                current.click();
            }
        }
    }

    items() {
        return Array.from(this.element.querySelectorAll('[data-sidebar-item]'));
    }

    focusItem(items, index) {
        items.forEach((item, itemIndex) => {
            item.setAttribute('tabindex', itemIndex === index ? '0' : '-1');
        });
        items[index].focus();
    }

    openModal(modalId) {
        const modal = document.getElementById(modalId);
        if (!modal) {
            return;
        }

        const offcanvas = document.getElementById('mobileSidebar');
        if (offcanvas && window.bootstrap) {
            window.bootstrap.Offcanvas.getOrCreateInstance(offcanvas).hide();
        }

        if (window.bootstrap) {
            window.bootstrap.Modal.getOrCreateInstance(modal).show();
        } else {
            modal.classList.add('show');
            modal.style.display = 'block';
        }
    }
}
