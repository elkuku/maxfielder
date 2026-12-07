import { Controller } from '@hotwired/stimulus';
import {t} from '../lib/i18n.js'

/* stimulusFetch: 'lazy' */
export default class extends Controller {
    static targets = ['status', 'statusicon', 'files', 'frames', 'movie', 'log', 'actions',
        'stepRow', 'step', 'elapsed', 'progress', 'progressBar'];

    runner

    connect() {
        const parent = this

        this.fetchStatus()

        this.runner = setInterval(function() {
            parent.fetchStatus().catch(console.log)

        }, 1000);
    }

    async fetchStatus() {
        this.statusiconTarget.classList.remove('d-none')
        const response = await fetch(this.element.dataset.fetchUrl);
        const responseText = await response.text()

        const status = JSON.parse(responseText)

        this.statusTarget.innerText = t({running: 'Running', error: 'Error', finished: 'Finished'}[status.status] ?? status.status);
        switch (status.status) {
            case 'running':
                this.statusTarget.classList.add('bg-warning')

                break
            case 'error':
                this.statusTarget.classList.remove('bg-warning')
                this.statusTarget.classList.add('bg-danger')

                clearInterval(this.runner)

                break

            case 'finished':
                this.statusTarget.classList.remove('bg-warning')
                this.statusTarget.classList.add('bg-success')

                clearInterval(this.runner)

                break
        }

        this.filesTarget.innerText = status.filesFinished;
        switch (status.filesFinished) {
            case false:
                this.filesTarget.classList.add('bg-warning')

                break
            case true:
                this.filesTarget.classList.remove('bg-warning')
                this.filesTarget.classList.add('bg-success')
                this.actionsTarget.classList.remove('d-none')

                break
        }

        this.framesTarget.innerText = status.framesDirCount;
        switch (status.framesDirCount) {
            case 'n/a':
                this.framesTarget.classList.add('bg-warning')

                break
            default:
                this.framesTarget.classList.remove('bg-warning')

                break
        }

        this.movieTarget.innerText = status.movieSize;
        switch (status.movieSize) {
            case 'n/a':
                this.movieTarget.classList.add('bg-warning')

                break
            default:
                this.movieTarget.classList.remove('bg-warning')

                break
        }

        this.showProgress(status)

        this.logTarget.innerText = status.log;
        this.logTarget.scrollTop = this.logTarget.scrollHeight;
        this.statusiconTarget.classList.add('d-none')

    }

    showProgress(status) {
        if (!this.hasStepRowTarget) {
            return
        }

        if ('running' !== status.status) {
            this.stepRowTarget.classList.add('d-none')

            return
        }

        this.stepRowTarget.classList.remove('d-none')

        const hasTotal = null !== status.progressTotal && status.progressTotal > 0
        let step = status.step || t('Starting...')

        if (hasTotal) {
            step += ` ${status.progressDone}/${status.progressTotal}`
            const percent = Math.min(100, Math.round(100 * status.progressDone / status.progressTotal))
            this.progressBarTarget.style.width = `${percent}%`
            this.progressBarTarget.innerText = `${percent}%`
            this.progressTarget.classList.remove('d-none')
        } else {
            this.progressTarget.classList.add('d-none')
        }

        this.stepTarget.innerText = step
        this.elapsedTarget.innerText = null === status.elapsedSeconds ? '' : t('running for {time}', {time: this.formatSeconds(status.elapsedSeconds)})
    }

    formatSeconds(seconds) {
        const minutes = Math.floor(seconds / 60)

        return minutes > 0 ? `${minutes} min ${seconds % 60} s` : `${seconds} s`
    }
}
