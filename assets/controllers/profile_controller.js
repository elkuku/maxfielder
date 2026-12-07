import {Controller} from '@hotwired/stimulus'
import mapboxgl from 'mapbox-gl'

import 'mapbox-gl/dist/mapbox-gl.css'

import '../styles/profile.css'
import {t} from '../lib/i18n.js'

/* stimulusFetch: 'lazy' */
export default class extends Controller {
    static values = {
        lat: Number,
        lon: Number,
        zoom: Number,
        maxfieldEngine: String,
        token: String,
    }

    static targets = ['lat', 'lon', 'zoom', 'position', 'dockerOptions', 'agentName', 'agentNameLabel']

    map = null

    connect() {
        let lat, lon, zoom

        if (this.latValue) {
            lat = this.latValue
            lon = this.lonValue
            zoom = this.zoomValue
        } else {
            lat = 0
            lon = 0
            zoom = 3
        }

        mapboxgl.accessToken = this.tokenValue

        this.map = new mapboxgl.Map({
            container: 'map',
            style: 'mapbox://styles/mapbox/streets-v12',
            center: [lon, lat],
            zoom: zoom,
        })

        // The page CSS can arrive after the map measured its container: follow its size.
        new ResizeObserver(() => this.map.resize()).observe(this.map.getContainer())

        this.map.addControl(new mapboxgl.NavigationControl(), 'top-left')
        this.map.addControl(new mapboxgl.FullscreenControl(), 'top-left')

        this.map.on('move', () => this.showPosition())
        this.map.on('moveend', () => this.updateFields())
        this.showPosition()

        // Initialize the docker options visibility on page load
        this._updateDockerOptions(this.maxfieldEngineValue)
        
        // Add form submit handler for validation
        const form = this.agentNameTarget.closest('form')
        if (form) {
            form.addEventListener('submit', (e) => this._handleSubmit(e))
        }
    }

    updateFields() {
        const center = this.map.getCenter()

        this.latTarget.value = center.lat.toFixed(7)
        this.lonTarget.value = center.lng.toFixed(7)
        this.zoomTarget.value = Math.round(this.map.getZoom())
    }

    showPosition() {
        const center = this.map.getCenter()

        this.positionTarget.textContent = t('Center: {lat}, {lon} · Zoom: {zoom}', {lat: center.lat.toFixed(6), lon: center.lng.toFixed(6), zoom: Math.round(this.map.getZoom())})
    }

    validateAgentName() {
        const value = this.agentNameTarget.value.trim()
        const formGroup = this.agentNameTarget.closest('.mb-3') || this.agentNameTarget.parentNode
        
        if (value === '') {
            // Show Bootstrap validation error
            this.agentNameTarget.classList.add('is-invalid')
            this.agentNameTarget.classList.remove('is-valid')
            
            // Create or update invalid feedback message
            let feedback = formGroup.querySelector('.invalid-feedback')
            if (!feedback) {
                feedback = document.createElement('div')
                feedback.className = 'invalid-feedback'
                formGroup.appendChild(feedback)
            }
            feedback.textContent = t('The agent name can not be empty.')
            return false
        } else {
            // Clear validation error
            this.agentNameTarget.classList.remove('is-invalid')
            this.agentNameTarget.classList.add('is-valid')
            
            // Remove invalid feedback if exists
            const feedback = formGroup.querySelector('.invalid-feedback')
            if (feedback) {
                feedback.remove()
            }
            return true
        }
    }

    checkEngineOptions(event) {
        this._updateDockerOptions(event.target.value)
    }

    _handleSubmit(event) {
        const isValid = this.validateAgentName()
        if (!isValid) {
            event.preventDefault()
            event.stopPropagation()
        }
    }

    _updateDockerOptions(engine) {
        this.dockerOptionsTarget.style.display = engine === 'docker' ? 'block' : 'none'
    }
}
