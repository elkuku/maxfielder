import {Controller} from '@hotwired/stimulus'
import {Modal} from 'bootstrap';
import {t} from '../lib/i18n.js'

/*
 * Opens the re-run modal for one maxfield. The modal content (its header and the options
 * form) is loaded from the given URL. The form opens the new run in a new tab, so the modal
 * closes once it is sent.
 */
/* stimulusFetch: 'lazy' */
export default class extends Controller {
    static targets = ['modal', 'content'];

    async open(event) {
        this.contentTarget.innerHTML = `<div class="modal-body">${t('Loading...')}</div>`;
        Modal.getOrCreateInstance(this.modalTarget).show();

        const response = await fetch(event.params.url);
        this.contentTarget.innerHTML = await response.text();
    }

    submitted() {
        // Let the browser send the form first.
        setTimeout(() => Modal.getOrCreateInstance(this.modalTarget).hide());
    }
}
