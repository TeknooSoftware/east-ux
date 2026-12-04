import { Controller } from '@hotwired/stimulus';
import { getComponent } from '@symfony/ux-live-component';
import { Modal } from 'bootstrap';

export default class extends Controller {
    static values = {
        url: String,
        modalId: String,
        csrfToken: String,
        csrfHeader: { type: String, default: 'X-CSRF-Token' },
        csrfField: { type: String, default: '_token' },
        // A trigger set by the server: its confirmation is shown when the controller connects
        autoOpen: { type: Boolean, default: false },
    }

    connect() {
        // Asked once by trigger: a Live re-render which moves the element connects its controller again
        if (this.autoOpenValue && !this.element.eastUxDeletionAsked) {
            this.element.eastUxDeletionAsked = true;
            this.askFromServer();
        }
    }

    disconnect() {
        // The trigger left the page while its confirmation was shown: the modal and its backdrop go with it
        if (this.serverModal && !this.element.isConnected) {
            this.serverModal.hide();
        }
    }

    delete(event) {
        event.preventDefault();

        this.ask();
    }

    // A server render can not click: the confirmation is shown, nothing is sent before the user confirms
    async askFromServer() {
        // The modal comes with the render of the trigger: wait for the next frame, as the loaders do
        await new Promise(resolve => requestAnimationFrame(() => setTimeout(resolve, 0)));

        this.serverModal = this.ask();
    }

    // Shows the confirmation and returns its modal, nothing when the page does not hold it
    ask() {
        const modalElement = this.findModal();
        if (!modalElement) {
            return null;
        }

        const modal = Modal.getInstance(modalElement) || new Modal(modalElement);

        // The listeners of this confirmation are removed when the modal is hidden, confirmed or cancelled: the confirm
        // button is shared by every row, a cancelled confirmation must not delete its row on the next confirmation
        const abortController = new AbortController();
        let confirmed = false;

        modalElement.addEventListener(
          'shown.bs.modal',
          (e) => {
              let confirmButton = e.target.querySelector('[data-confirm-button]');
              confirmButton.addEventListener(
                'click',
                (e) => {
                    e.stopPropagation();
                    confirmed = true;
                    this.executeDelete();
                    modal.hide();
                },
                {
                    once: true,
                    signal: abortController.signal
                }
            )
          },
          {
              once: true,
              signal: abortController.signal
          }
        );

        modalElement.addEventListener(
            'hidden.bs.modal',
            () => {
                abortController.abort();

                if (!confirmed) {
                    this.dispatch('cancelled');
                }
            },
            { once: true }
        );

        modal.show();

        return modal;
    }

    // Every list window renders its own modal with the same id: the one of the window of the row comes first
    findModal() {
        const windowElement = this.element.closest('.window');
        if (windowElement && this.modalIdValue) {
            const modalElement = windowElement.querySelector(`#${CSS.escape(this.modalIdValue)}`);
            if (modalElement) {
                return modalElement;
            }
        }

        return document.getElementById(this.modalIdValue);
    }

    async executeDelete() {
        try {
            // The token is sent in the body field `csrfField`, read by East Common's `CheckCsrfToken` on a route with
            // `csrfTokenId`, and in the header `csrfHeader`, for an application checking the header
            const response = await fetch(this.urlValue, {
                method: 'POST',
                headers: {
                    [this.csrfHeaderValue]: this.csrfTokenValue,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: new URLSearchParams({ [this.csrfFieldValue]: this.csrfTokenValue })
            });

            if (response.ok || response.redirected) {
                // The application may take over: `preventDefault()` on `delete-item:deleted` keeps the component
                // from being rendered again, such as the window of the object which has just been deleted
                if (this.dispatch('deleted').defaultPrevented) {
                    return;
                }

                const liveComponentElement = this.element.closest('[data-controller~="live"]');

                if (liveComponentElement) {
                    const component = await getComponent(liveComponentElement);
                    await component.render();
                }
            }
        } catch (error) {
            console.error('Delete error:', error);
        }
    }
}
