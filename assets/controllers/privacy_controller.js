import { Controller } from '@hotwired/stimulus';
import { visit as turboVisit } from '@hotwired/turbo';

/**
 * Guarda el modo privacidad en el servidor y vuelve a renderizar la página
 * con Turbo para que los montos se enmascaren/muestren en el HTML (no sólo
 * en la pantalla) sin hacer una recarga completa del navegador.
 *
 * El cambio se anima con una opacidad suave sobre el body para que la
 * transición a oculto/visible sea sutil y no un parpadeo brusco.
 */
export default class extends Controller {
    connect() {
        this.busy = false;
        document.addEventListener('turbo:load', this.onTurboLoad.bind(this));
    }

    disconnect() {
        document.removeEventListener('turbo:load', this.onTurboLoad.bind(this));
    }

    onTurboLoad() {
        document.body.classList.remove('privacy-fading');
    }

    async toggle() {
        if (this.busy) {
            return;
        }

        this.busy = true;
        const ocultar = this.element.dataset.privacyHidden !== '1';

        try {
            const response = await fetch(this.element.dataset.privacyUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': this.element.dataset.privacyToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({ ocultar }),
            });

            if (!response.ok) {
                throw new Error(`No se pudo guardar la preferencia (${response.status}).`);
            }

            // Desvanece suavemente antes de que Turbo reemplace el cuerpo,
            // luego se restaura en turbo:load (onTurboLoad).
            document.body.classList.add('privacy-fading');

            // Vuelve a renderizar con Turbo (sin recarga completa del navegador)
            // para que el servidor devuelva los montos enmascarados o visibles.
            turboVisit(location.href);
        } catch (error) {
            document.body.classList.remove('privacy-fading');
            this.busy = false;
            console.error('Modo privacidad:', error);
        }
    }
}
