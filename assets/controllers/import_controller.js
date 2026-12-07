import {Controller} from '@hotwired/stimulus'

import {t, locale} from '../lib/i18n.js'

import '../styles/import.css'

const STATUSES = {
    created: {label: 'New', color: 'success', icon: 'plus-circle'},
    updated: {label: 'Updated', color: 'primary', icon: 'arrow-repeat'},
    guid_added: {label: 'GUID added', color: 'info', icon: 'fingerprint'},
    unchanged: {label: 'Unchanged', color: 'secondary', icon: 'check2'},
    conflict: {label: 'Skipped', color: 'warning', icon: 'sign-merge-left'},
    invalid: {label: 'Invalid', color: 'danger', icon: 'x-circle'},
}

const IMAGES = {
    downloaded: {label: 'Downloaded', color: 'success', icon: 'image'},
    exists: {label: 'Already there', color: 'secondary', icon: 'images'},
    none: {label: 'No image', color: 'light', icon: 'image-alt'},
    failed: {label: 'Failed', color: 'danger', icon: 'exclamation-triangle'},
}

/*
 * Import page: checks the pasted portal list in the browser, then sends it in small
 * batches and shows the result of every portal while the import runs.
 */
/* stimulusFetch: 'lazy' */
export default class extends Controller {
    static values = {
        analyzeUrl: String,
        batchUrl: String,
        csrfToken: String,
    }

    static targets = [
        'formCard', 'input', 'analysis', 'importImages', 'forceUpdate', 'startButton',
        'progressCard', 'title', 'cancelButton', 'resumeButton', 'doneButton', 'againButton',
        'progress', 'bar', 'processed', 'batch', 'elapsed', 'rate', 'eta', 'format',
        'error', 'counters', 'imageCounters', 'logInfo', 'follow', 'logBox', 'log',
    ]

    items = []
    analyzeTimer = null
    analyzeRun = 0

    connect() {
        this.beforeUnload = (event) => {
            if (this.running) {
                event.preventDefault()
            }
        }
        window.addEventListener('beforeunload', this.beforeUnload)
    }

    disconnect() {
        window.removeEventListener('beforeunload', this.beforeUnload)
        clearInterval(this.clock)
    }

    // ---------------------------------------------------------------- input

    analyze() {
        clearTimeout(this.analyzeTimer)
        this.items = []
        this.startButtonTarget.disabled = true

        if (!this.inputTarget.value.trim()) {
            this.showAnalysis('secondary', 'clipboard', t('Paste JSON or drop a file to start.'))

            return
        }

        this.showAnalysis('secondary', 'hourglass-split', t('Checking…'))
        this.analyzeTimer = setTimeout(() => this.runAnalysis(), 300)
    }

    async runAnalysis() {
        const run = ++this.analyzeRun
        const text = this.inputTarget.value
        let data

        try {
            data = JSON.parse(text)
        } catch (error) {
            this.showAnalysis('danger', 'x-circle', this.escape(t('This is not valid JSON: {error}', {error: error.message})))

            return
        }

        if (!Array.isArray(data)) {
            this.showAnalysis('danger', 'x-circle', t('Expected a JSON list of portals: [ {…}, {…} ].'))

            return
        }

        const items = data.filter((item) => item && typeof item === 'object' && !Array.isArray(item))

        if (!items.length) {
            this.showAnalysis('danger', 'x-circle', t('The list contains no portals.'))

            return
        }

        const response = await this.post(this.analyzeUrlValue, {items: items.slice(0, 20)})
            .catch((error) => ({ok: false, data: {error: error.message}}))

        if (run !== this.analyzeRun) {
            return
        }

        if (!response.ok) {
            this.showAnalysis('danger', 'x-circle', this.escape(response.data.error ?? t('The list could not be checked.')))

            return
        }

        this.items = items
        this.detectedFormat = response.data.format
        const ignored = data.length - items.length
        const size = new Blob([text]).size

        this.showAnalysis(
            'success',
            'check-circle',
            t('{count} portals · format {format}', {
                count: `<strong>${this.number(items.length)}</strong>`,
                format: `<strong>${this.escape(response.data.format)}</strong>`,
            })
            + ` · ${this.bytes(size)}`
            + (ignored ? ' · ' + t('{count} entries that are no portal will be ignored', {count: this.number(ignored)}) : '')
        )
        this.startButtonTarget.disabled = false
    }

    showAnalysis(color, icon, html) {
        this.analysisTarget.className = `import-analysis small mt-2 text-${color === 'secondary' ? 'body-secondary' : color}`
        this.analysisTarget.innerHTML = `<i class="bi bi-${icon}"></i> ${html}`
    }

    dragOver(event) {
        event.preventDefault()
        this.inputTarget.classList.add('import-dragover')
    }

    dragLeave() {
        this.inputTarget.classList.remove('import-dragover')
    }

    async drop(event) {
        const file = event.dataTransfer?.files?.[0]

        if (!file) {
            this.dragLeave()

            return
        }

        event.preventDefault()
        this.dragLeave()
        this.inputTarget.value = await file.text()
        this.showAnalysis('secondary', 'file-earmark', t('Loaded {file} ({size}).', {file: this.escape(file.name), size: this.bytes(file.size)}))
        this.analyze()
    }

    clear() {
        this.inputTarget.value = ''
        this.analyze()
        this.inputTarget.focus()
    }

    // --------------------------------------------------------------- import

    start() {
        if (!this.items.length) {
            return
        }

        this.batchSize = this.importImagesTarget.checked ? 5 : 50
        this.options = {
            importImages: this.importImagesTarget.checked,
            forceUpdate: this.forceUpdateTarget.checked,
        }
        this.offset = 0
        this.batchNumber = 0
        this.batchCount = Math.ceil(this.items.length / this.batchSize)
        this.counts = {}
        this.imageCounts = {}
        this.filter = null
        this.activeTime = 0

        this.logTarget.innerHTML = ''
        this.formatTarget.textContent = this.detectedFormat ?? '–'
        this.formCardTarget.classList.add('d-none')
        this.progressCardTarget.classList.remove('d-none')
        this.renderCounters()
        this.run()
    }

    async run() {
        this.running = true
        this.stopRequested = false
        this.runStartedAt = performance.now()
        this.setState('running')
        this.clock = setInterval(() => this.updateTimes(), 500)

        while (this.offset < this.items.length && !this.stopRequested) {
            const batch = this.items.slice(this.offset, this.offset + this.batchSize)
            this.batchTarget.textContent = t('{number} / {total} ({count} portals)', {number: this.number(this.batchNumber + 1), total: this.number(this.batchCount), count: batch.length})
            this.titleTarget.textContent = t('Importing portals {from}–{to} of {total}…', {from: this.number(this.offset + 1), to: this.number(this.offset + batch.length), total: this.number(this.items.length)})

            let response

            try {
                response = await this.post(this.batchUrlValue, {...this.options, items: batch, offset: this.offset})
            } catch (error) {
                response = {ok: false, data: {error: t('Network error: {error}', {error: error.message})}}
            }

            if (!response.ok) {
                this.fail(t('Batch {number} (portals {from}–{to}) failed: {error}', {
                    number: this.batchNumber + 1,
                    from: this.offset + 1,
                    to: this.offset + batch.length,
                    error: response.data.error ?? `HTTP ${response.status}`,
                }))

                return
            }

            this.formatTarget.textContent = response.data.format
            response.data.results.forEach((result) => this.addResult(result))
            this.offset += batch.length
            this.batchNumber++
            this.updateProgress()
        }

        this.pause()
        this.setState(this.offset >= this.items.length ? 'done' : 'stopped')
    }

    cancel() {
        this.stopRequested = true
        this.cancelButtonTarget.disabled = true
        this.titleTarget.textContent = t('Stopping after this batch…')
    }

    resume() {
        this.errorTarget.classList.add('d-none')
        this.run()
    }

    again() {
        this.progressCardTarget.classList.add('d-none')
        this.formCardTarget.classList.remove('d-none')
        this.clear()
    }

    fail(message) {
        this.pause()
        this.errorTarget.innerHTML = `<i class="bi bi-exclamation-octagon"></i> ${this.escape(message)}`
        this.errorTarget.classList.remove('d-none')
        this.setState('failed')
    }

    pause() {
        this.running = false
        clearInterval(this.clock)
        this.activeTime += performance.now() - this.runStartedAt
        this.runStartedAt = null
        this.updateTimes()
    }

    setState(state) {
        const running = 'running' === state
        const done = 'done' === state

        this.cancelButtonTarget.classList.toggle('d-none', !running)
        this.cancelButtonTarget.disabled = false
        this.resumeButtonTarget.classList.toggle('d-none', running || done)
        this.doneButtonTarget.classList.toggle('d-none', running)
        this.againButtonTarget.classList.toggle('d-none', running)

        const bar = this.barTarget
        bar.classList.toggle('progress-bar-animated', running)
        bar.classList.toggle('progress-bar-striped', running)
        bar.classList.toggle('bg-success', done)
        bar.classList.toggle('bg-danger', 'failed' === state)
        bar.classList.toggle('bg-warning', 'stopped' === state)

        if (done) {
            this.titleTarget.innerHTML = `<i class="bi bi-check-circle text-success"></i> ${this.escape(t('Import finished: {summary}', {summary: this.summary()}))}`
        } else if ('stopped' === state) {
            this.titleTarget.innerHTML = `<i class="bi bi-pause-circle text-warning"></i> ${this.escape(t('Stopped after {count} of {total} portals', {count: this.number(this.offset), total: this.number(this.items.length)}))}`
        } else if ('failed' === state) {
            this.titleTarget.innerHTML = `<i class="bi bi-exclamation-octagon text-danger"></i> ${this.escape(t('Import stopped at portal {number}', {number: this.number(this.offset + 1)}))}`
        }
    }

    // ------------------------------------------------------------- progress

    addResult(result) {
        this.counts[result.status] = (this.counts[result.status] ?? 0) + 1

        if ('skipped' !== result.image) {
            this.imageCounts[result.image] = (this.imageCounts[result.image] ?? 0) + 1
        }

        const status = STATUSES[result.status] ?? {label: result.status, color: 'secondary', icon: 'question'}
        const image = IMAGES[result.image]

        const row = document.createElement('tr')
        row.dataset.status = result.status
        row.dataset.image = result.image
        row.className = 'import-new'
        row.innerHTML = `
            <td>${result.index + 1}</td>
            <td>
                <div>${this.escape(result.name) || `<em class="text-body-secondary">${t('no title')}</em>`}</div>
                <div class="import-guid font-monospace">${this.escape(result.guid)}</div>
            </td>
            <td><span class="badge text-bg-${status.color}"><i class="bi bi-${status.icon}"></i> ${t(status.label)}</span></td>
            <td>${image ? `<span class="badge text-bg-${image.color}" title="${this.escape(result.imageMessage)}"><i class="bi bi-${image.icon}"></i> ${t(image.label)}</span>` : '<span class="text-body-secondary">–</span>'}</td>
            <td class="small">${this.escape(result.message)}${image && result.imageMessage ? `<br><span class="text-body-secondary">${this.escape(result.imageMessage)}</span>` : ''}</td>`
        this.applyFilter(row)
        this.logTarget.append(row)
    }

    updateProgress() {
        const total = this.items.length
        const percent = total ? Math.floor(this.offset / total * 100) : 100

        this.barTarget.style.width = `${percent}%`
        this.barTarget.textContent = `${percent}%`
        this.progressTarget.setAttribute('aria-valuenow', percent)
        this.processedTarget.textContent = `${this.number(this.offset)} / ${this.number(total)}`
        this.renderCounters()
        this.updateTimes()

        if (this.followTarget.checked) {
            this.logBoxTarget.scrollTop = this.logBoxTarget.scrollHeight
        }
    }

    updateTimes() {
        const elapsed = (this.activeTime + (this.runStartedAt ? performance.now() - this.runStartedAt : 0)) / 1000
        this.elapsedTarget.textContent = this.duration(elapsed)

        if (!this.offset || elapsed < 0.1) {
            return
        }

        const rate = this.offset / elapsed
        this.rateTarget.textContent = t('{rate} portals/s', {rate: this.number(rate >= 10 ? Math.round(rate) : Number(rate.toFixed(1)))})
        this.etaTarget.textContent = this.offset >= this.items.length
            ? t('done')
            : `~ ${this.duration((this.items.length - this.offset) / rate)}`
    }

    renderCounters() {
        const total = Object.values(this.counts).reduce((sum, count) => sum + count, 0)

        this.countersTarget.innerHTML = this.counterButton(null, t('All'), 'secondary', 'list-ul', total)
            + Object.entries(STATUSES)
                .map(([key, status]) => this.counterButton(key, t(status.label), status.color, status.icon, this.counts[key] ?? 0))
                .join('')

        this.imageCountersTarget.innerHTML = this.options.importImages
            ? `<span class="small text-body-secondary align-self-center me-1">${t('Images:')}</span>`
            + Object.entries(IMAGES)
                .map(([key, image]) => this.counterButton(`image:${key}`, t(image.label), image.color, image.icon, this.imageCounts[key] ?? 0))
                .join('')
            : ''

        const shown = this.filter ? this.logTarget.querySelectorAll('tr:not(.d-none)').length : total
        this.logInfoTarget.textContent = this.filter
            ? t('Log: {shown} of {total} portals (filtered)', {shown: this.number(shown), total: this.number(total)})
            : t('Log: {total} portals', {total: this.number(total)})
    }

    counterButton(filter, label, color, icon, count) {
        const active = (this.filter ?? null) === filter
        const outline = 'light' === color ? 'secondary' : color

        return `<button type="button" class="btn btn-sm ${active ? `btn-${outline}` : `btn-outline-${outline}`} import-counter${active ? ' active' : ''}"
                    data-action="import#filterLog" data-import-filter-param="${filter ?? ''}" ${count || !filter ? '' : 'disabled'}>
                    <i class="bi bi-${icon}"></i> ${label} <span class="badge text-bg-light ms-1">${this.number(count)}</span>
                </button>`
    }

    filterLog(event) {
        const filter = event.params.filter || null
        this.filter = this.filter === filter ? null : filter
        this.logTarget.querySelectorAll('tr').forEach((row) => this.applyFilter(row))
        this.renderCounters()
    }

    applyFilter(row) {
        let visible = true

        if (this.filter?.startsWith('image:')) {
            visible = row.dataset.image === this.filter.slice(6)
        } else if (this.filter) {
            visible = row.dataset.status === this.filter
        }

        row.classList.toggle('d-none', !visible)
    }

    summary() {
        const parts = Object.entries(STATUSES)
            .filter(([key]) => this.counts[key])
            .map(([key, status]) => `${t(status.label)}: ${this.number(this.counts[key])}`)

        if (this.imageCounts.downloaded) {
            parts.push(t('{count} images downloaded', {count: this.number(this.imageCounts.downloaded)}))
        }

        return t('{count} portals in {time}', {count: this.number(this.items.length), time: this.duration(this.activeTime / 1000)}) + (parts.length ? ` (${parts.join(', ')})` : '')
    }

    // -------------------------------------------------------------- helpers

    async post(url, body) {
        const response = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-Token': this.csrfTokenValue,
            },
            body: JSON.stringify(body),
        })

        let data = {}
        try {
            data = await response.json()
        } catch {
            data = {error: `HTTP ${response.status} ${response.statusText}`}
        }

        return {ok: response.ok, status: response.status, data}
    }

    number(value) {
        return new Intl.NumberFormat(locale()).format(value)
    }

    bytes(size) {
        return size < 1024 * 1024 ? `${Math.ceil(size / 1024)} KB` : `${(size / 1024 / 1024).toFixed(1)} MB`
    }

    duration(seconds) {
        if (seconds < 60) {
            return `${seconds < 10 ? this.number(Number(seconds.toFixed(1))) : Math.round(seconds)} s`
        }

        const minutes = Math.floor(seconds / 60)

        return `${minutes} min ${Math.round(seconds % 60)} s`
    }

    escape(text) {
        const entities = {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}

        return String(text ?? '').replace(/[&<>"']/g, (char) => entities[char])
    }
}
