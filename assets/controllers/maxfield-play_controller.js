import {Controller} from '@hotwired/stimulus'
import {Modal} from "bootstrap"

import '../styles/map/play.css'

import mapboxgl from 'mapbox-gl'
import 'mapbox-gl/dist/mapbox-gl.min.css'

import turfLineString from 'turf-linestring'
import turfCircle from 'turf-circle'
import turfDistance from 'turf-distance'
import turfFeature from 'turf-feature'
import turfFeatureCollection from 'turf-featurecollection'
import turfPoint from 'turf-point'

import Swal from '../lib/swal.js'

import {MapboxAPI} from '../lib/MapboxAPI.js'
import {MapDataLoader} from '../lib/MapDataLoader.js'
import {MapObjects} from '../lib/MapObjects.js'
import {t} from '../lib/i18n.js'

// Map styles with a dark look (see MapBoxStylesEnum); the others are light.
const DARK_MAP_STYLES = [
    'mapbox/dark-v11',
    'mapbox/navigation-night-v1',
    'mapbox/satellite-v9',
    'mapbox/satellite-streets-v12',
]

/* stimulusFetch: 'lazy' */
export default class extends Controller {
    static values = {
        path: String,
        mapboxGlToken: String,
        defaultStyle: String,
        userId: Number,
        urls: Object,
    }

    static targets = [
        'keys', 'errorMessage', 'linkselect',
        'optionsBox', 'optionsBoxTrigger',
        'farmOptions', 'distanceBar',
        'btnModeFarm', 'btnModeLink',
        'selProfile',
        'messageBox', 'farmCounter'
    ]

    maxfieldData = null
    waypointIdMap = null

    links = []
    distance = 0
    location = null
    destination = null

    map = null
    modal = null

    bounds = null
    markers = {}

    trackHeading = false
    hasCompass = false
    headingEvent = null
    headingCheckHandle = null
    lastHeadingUpdate = 0
    showDone = true
    centerLocation = false
    isFullscreen = false
    isBusy = false
    dragHandle = null
    /* 'farm' or 'link' */
    mode = ''

    optimizedRoutePoints = null
    proximityPoints = []

    userData = {}

    MapboxAPI = null
    MapDataLoader = null
    MapObjects = null

    disconnect() {
        this._stopHeading()
    }

    async connect() {
        this.modal = new Modal('#exampleModal')
        this.optimizedRoutePoints = new Map()
        this.MapboxAPI = new MapboxAPI(this.mapboxGlTokenValue)
        this.MapDataLoader = new MapDataLoader(this.urlsValue, this.userIdValue);
        this.MapObjects = new MapObjects;

        this._setupMap()
    }

    async _loadData() {
        const response = await fetch(this.urlsValue.get_data)
        const data = await response.json()

        this.maxfieldData = data.jsonData
        this.waypointIdMap = data.waypointIdMap
    }

    async _setupMap() {
        try {
            await this._loadData()
            await this._loadUserData()
        } catch (error) {
            console.error(error)
            alert(error)
        }

        mapboxgl.accessToken = this.mapboxGlTokenValue
        this.map = new mapboxgl.Map({
            container: 'map',
            center: [this.maxfieldData.waypoints[0].lon, this.maxfieldData.waypoints[0].lat],
            zoom: 14,
        })

        // The page CSS can arrive after the map measured its container: follow its size.
        new ResizeObserver(() => this.map.resize()).observe(this.map.getContainer())

        this.map.setStyle('mapbox://styles/' + this.defaultStyleValue)
        this._matchThemeToStyle(this.defaultStyleValue)

        this.map.on('dragstart', this.startDrag.bind(this))
        this.map.on('dragend', this.endDrag.bind(this))

        this.map.on('load', () => {
            const el = document.createElement('div')
            el.className = 'destinationMarker'
            el.innerHTML = 'O'

            this.destinationMarker = new mapboxgl.Marker(el)
                .setLngLat([0, 0])
                .addTo(this.map)

            this.map.addControl(this.getFarmCounter())
            this.map.addControl(this.getMessageBox())
            this.map.addControl(new mapboxgl.FullscreenControl(), 'top-left')
            this.map.addControl(new mapboxgl.NavigationControl({
                visualizePitch: true
            }), 'top-left')
            this.map.addControl(this.getZoomControl())
            this.map.addControl(this.getGeolocateControl(), 'bottom-right')
            this.map.addControl(this.getPlayControl(), 'bottom-left')
            // Bottom controls stack upwards: the distance bar goes above the link list.
            this.map.addControl(this.getDistanceBar(), 'bottom-left')
            this.map.addControl(this.getOptionsBox())
            this.map.addControl(this.getModeBox())

            this.loadFarmLayer()
            this.zoomAll()

            if (this.userData.current_point >= 0 && this.userData.current_point !== null) {
                // Link mode
                this.showDestination(this.userData.current_point)
                this.linkselectTarget.value = this.userData.current_point
                this._setMode('link')
            } else {
                this._setMode('farm')
            }

            // Fix for map only showing partial content on initial load
            setTimeout(() => this.map.resize(), 100)
        })

        this.map.on('style.load', () => {
            this.addObjects()
        })

        this.map.on('resize', () => {
            this.isFullscreen = !!document.fullscreenElement
        })
    }

    addObjects() {
        this.map.addSource('trace', {type: 'geojson', data: turfLineString([[0, 0], [0, 0]])})
        this.map.addLayer(this.MapObjects.getTrace())

        const circle = this.MapObjects.getCircle()
        circle.source.data = turfCircle([0, 0], .04)
        this.map.addLayer(circle)

        this.map.addSource('route', {
            type: 'geojson',
            data: turfFeatureCollection([])
        })
        this.map.addLayer(this.MapObjects.getRoutlineActive())
        this.map.addLayer(this.MapObjects.getRouteArrows())

        // A new map style starts without these layers: draw the line and the circles again.
        this.proximityPoints = []
        this.updateObjects()
    }

    _clearProxiMarkers() {
        if (this.proximityPoints.length) {
            this.proximityPoints.forEach((point, index) => {
                this.map.removeLayer("proxipoint" + index)
                this.map.removeSource("proxipoint" + index)
            })
            this.proximityPoints = []
        }
    }

    updateObjects() {
        // Before the first position, and while a new map style loads, there is nothing to draw on.
        if (!this.location || !this.map.getSource('trace')) {
            return
        }

        if ('farm' === this.mode) {
            this._clearProxiMarkers()
            this.maxfieldData.waypoints.forEach((point, index) => {
                if (false === this.userData.farm_done.includes(index)) {
                    const distance = turfDistance(this.location, [point.lon, point.lat]) * 1000
                    if (distance <= 40) {
                        this.proximityPoints.push(index)
                    }
                }
            })

            this.proximityPoints.forEach((point, index) => {
                const proxi = this.MapObjects.getCircle()
                proxi.id = 'proxipoint' + index
                proxi.source.data = turfCircle([this.maxfieldData.waypoints[point].lon, this.maxfieldData.waypoints[point].lat], .04)
                this.map.addLayer(proxi)
            })
        } else {
            this._clearProxiMarkers()
        }

        if (this.destination && 'link' === this.mode) {

            this.distance = turfDistance(this.location, this.destination).toFixed(3) * 1000;

            this.map.getSource('trace').setData(turfLineString([this.location.geometry.coordinates, this.destination.geometry.coordinates]));

            if (this.distance <= 50) {
                this.map.getSource('circle').setData(turfCircle(this.location, .04))
            } else {
                this.map.getSource('circle').setData(turfCircle([0, 0], .04))
            }

            let dist = 0;
            let style = '';
            if (this.distance < 100) {
                dist = 100 - this.distance
                if (dist < 20) {
                    style = ' bg-success'
                } else if (dist < 50) {
                    style = ' bg-warning'
                } else {
                    style = ' bg-danger'
                }
            }

            this.distanceBarTarget.innerHTML =
                `<div class="progress progress-big" role="progressbar">
                   <div 
                   class="progress-bar progress-bar-striped progress-bar-animated${style}" 
                   style="width: ${dist}%"
                   >
                   </div>
                   &nbsp;${this.distance} m
                </div>`;
        } else {
            this.map.getSource('circle').setData(turfCircle([0, 0], .04));
            this.map.getSource('trace').setData(turfLineString([[0, 0], [0, 0]]));
            this.distanceBarTarget.innerHTML = '';
        }
    }

    getBounds() {
        if (!this.bounds) {
            this.bounds = new mapboxgl.LngLatBounds()

            this.maxfieldData.waypoints.forEach(function (o) {
                this.bounds.extend([o.lon, o.lat])
            }.bind(this))
        }

        return this.bounds
    }

    getPlayControl() {
        return {
            onAdd: () => {
                const container = document.createElement('div')
                container.classList.add('mapboxgl-ctrl')
                this.playControl = container

                let linkList = `<option value="-1">${t('Start...')}</option>`
                let num = 1
                this.maxfieldData.links.forEach(function (link, i) {
                    linkList += '<option value="' + i + '">' + num + ' - ' + link.name + '</option>'
                    num++
                })

                container.innerHTML = ''
                    //+'<div id="instructions"></div>'
                    + '<select id="groupSelect" class="form-control" data-maxfield-play-target="linkselect" data-action="maxfield-play#jumpToLink">'
                    + linkList
                    + '</select>'
                    + '<button class="btn btn-outline-success" id="btnNext" data-action="maxfield-play#nextLink">' + t('Start...') + ' (' + this.maxfieldData.links.length + ')</button><br />'

                return container
            }, getDefaultPosition: () => {
                return 'bottom-left'
            }, onRemove: () => {
            }
        }
    }

    getModeBox() {
        return {
            onAdd: () => {
                return document.getElementById('modeBox')
            }, getDefaultPosition: () => {
                return 'top-right'
            }, onRemove: () => {
            }
        }
    }

    getDistanceBar() {
        return {
            onAdd: () => {
                const container = document.createElement('div')
                container.classList.add('mapboxgl-ctrl')
                container.innerHTML = '<div data-maxfield-play-target="distanceBar" id="distanceBar"></div>'
                this.distanceBarControl = container
                return container
            }, getDefaultPosition: () => {
                return 'top-left'
            }, onRemove: () => {
            }
        }
    }

    getOptionsBox() {
        return {
            onAdd: () => {
                return document.getElementById('optionsBox')
            }, getDefaultPosition: () => {
                return 'top-right'
            }, onRemove: () => {
            }
        }
    }

    getZoomControl() {
        return {
            onAdd: () => {
                return document.getElementById('zoomBox')
            }, getDefaultPosition: () => {
                return 'bottom-right'
            }, onRemove: () => {
            }
        }
    }

    getMessageBox() {
        return {
            onAdd: () => {
                return this.messageBoxTarget
            }, getDefaultPosition: () => {
                return 'top-left'
            }, onRemove: () => {
            }
        }
    }

    getFarmCounter() {
        return {
            onAdd: () => {
                return this.farmCounterTarget
            }, getDefaultPosition: () => {
                return 'top-left'
            }, onRemove: () => {
            }
        }
    }

    getGeolocateControl() {
        const control = new mapboxgl.GeolocateControl({
            fitBoundsOptions: {
                linear: true,
                minZoom: 18,
                maxZoom: 18,
            },
            positionOptions: {
                enableHighAccuracy: true
            },
            trackUserLocation: true,
            showUserHeading: true
        })

        control.on('geolocate', this.onLocationFound.bind(this))

        return control
    }

    onLocationFound(event) {
        this.location = turfPoint([event.coords.longitude, event.coords.latitude])

        if (this.centerLocation && false === this.isBusy) {
            this.map.flyTo({center: this.location.geometry.coordinates})
        }

        // Without a compass, use the direction of travel (only reported while moving).
        if (this.trackHeading && false === this.hasCompass && Number.isFinite(event.coords.heading)) {
            this._rotateToHeading(event.coords.heading)
        }

        this.updateObjects()
    }

    zoomIn() {
        this.map.zoomIn()
    }

    zoomOut() {
        this.map.zoomOut()
    }

    zoomAll() {
        if ('link' === this.mode) {
            if (this.location) {
                const bounds = new mapboxgl.LngLatBounds()
                bounds.extend(this.location.geometry.coordinates)
                bounds.extend(this.destination.geometry.coordinates)
                this.map.fitBounds(bounds, {bearing: this.map.getBearing(), padding: this._fitPadding()})
                this.startDrag()
            } else {
                alert(t('Get location first'))
            }
        } else {
            this.map.fitBounds(this.getBounds(), {padding: this._fitPadding()})
        }
    }

    /**
     * The margin around what "Show all" fits on the map: clear of the buttons on the right and,
     * in link mode, of the link list at the bottom. A phone has little room to spare.
     */
    _fitPadding() {
        if (window.innerWidth >= 576) {
            return 'link' === this.mode ? {top: 100, bottom: 250, left: 100, right: 100} : 100
        }

        return 'link' === this.mode
            ? {top: 70, bottom: 220, left: 40, right: 90}
            : {top: 70, bottom: 30, left: 30, right: 80}
    }

    async loadFarmLayer() {
        if (this.markers.farm && this.markers.farm.length) {
            this._removeLayer('farm')
        }
        this.markers.farm = [];
        let cnt = 0
        this.maxfieldData.waypoints.forEach(function (o) {
            const numKeys = o.keys
            let css = numKeys > 3 ? 'circle farmalot' : 'circle'

            let hasKeys = 0
            let capsules = ''
            for (let i = 0; i < this.userData.keys.length; i++) {
                if (this.userData.keys[i].guid === this.waypointIdMap[cnt].guid) {
                    hasKeys = this.userData.keys[i].count
                    capsules = this._formatKeyDetails(this.userData.keys[i])
                    if (hasKeys >= numKeys) {
                        css += ' farm-done'
                    }
                }
            }

            const id = this.hashCode(o.lon.toString() + o.lat.toString())
            const el = document.createElement('div')
            const isDone = this.userData.farm_done.includes(cnt)
            el.className = 'farm-layer'
            el.className += isDone ? ' done' : ''
            el.innerHTML = `<b class="${css}">${numKeys ? numKeys : '-'}<span class="hasKeys">${hasKeys ? '&nbsp;' + hasKeys : ''}</span></b>`
            const popup = `
                <div class="float-end" style="border: 1px solid gray;padding: 5px;">
                <input type="checkbox" id="${id}chkDone"
                ${isDone ? 'checked' : ''}
                data-action="maxfield-play#toggleDone"
                data-maxfield-play-marker-param="${cnt}"
                > <label for="${id}chkDone">Done</label>
                </div>
                <img src="/waypoint_thumb/${this.waypointIdMap[cnt].guid}" width="60px" height="60px" alt="thumbnail image">
                <br>
                <b>${o.name}</b>
                <hr>
                ${o.description} ${hasKeys ? '(' + hasKeys + ')' : ''}${capsules}
                <hr>
                <input type="checkbox" id="${id}"
                data-action="maxfield-play#toggleRoutePoint"
                data-maxfield-play-lat-param="${o.lat}"
                data-maxfield-play-lon-param="${o.lon}"
                data-maxfield-play-id-param="${cnt}"
                > <label for="${id}">Route</label>
                <button class="btn btn-outline-info btn-sm"
                data-action="maxfield-play#getRoute"
                data-maxfield-play-lat-param="${o.lat}"
                data-maxfield-play-lon-param="${o.lon}"
                >NAV</button>`
            const marker = new mapboxgl.Marker(el)
                .setLngLat([o.lon, o.lat])
                .setPopup(new mapboxgl.Popup().setHTML(popup))
                .addTo(this.map)
            this.markers.farm.push(marker)
            cnt++
        }.bind(this))
    }

    toggleShowDone(event) {
        this.showDone = event.target.checked
        this._checkShowDone()
    }

    _checkShowDone() {
        this.markers.farm.forEach((e) => {
            if (e._element.classList.contains('done')) {
                e._element.style.display = this.showDone ? 'block' : 'none'
            }
        })
    }

    toggleDone(event) {
        const element = this.markers.farm[event.params.marker]
        if (event.target.checked) {
            element.addClassName('done')
            this.userData.farm_done.push(event.params.marker)
            const popup = document.getElementsByClassName('mapboxgl-popup');
            if (popup.length) {
                popup[0].remove();
            }
            if (false === this.showDone) {
                element._element.style.display = 'none'
            }
        } else {
            element.removeClassName('done')
            this.userData.farm_done = this.userData.farm_done.filter(item => item !== event.params.marker)
        }
        this.updateFarmCounter()
        this._uploadDone()
    }

    updateFarmCounter() {
        this.farmCounterTarget.innerText = this.markers.farm.length - this.userData.farm_done.length
    }

    async _uploadDone() {
        const response = await this.MapDataLoader.uploadUserData({
            farm_done: this.userData.farm_done
        })
        this._showResponse(response)
    }

    async _showResponse(response) {
        if (response.ok) {
            this._clearMessageBox()
        } else {
            try {
                const data = await response.json()
                if (data['error']) {
                    this.displayMessage(data['error'], 'danger')
                } else {
                    this.displayMessage('Error uploading user data', 'danger')

                }
            } catch (err) {
                this.displayMessage('Error parsing user data', 'danger')
                console.log('error', err)
            }
        }
    }

    _clearMessageBox() {
        this.messageBoxTarget.innerHTML = ''
    }

    displayMessage(message, type) {
        this.messageBoxTarget.innerHTML = message
        this.messageBoxTarget.removeAttribute('class')
        this.messageBoxTarget.classList.add('alert', 'alert-' + type)
    }

    async getRoute(event) {
        if (null === this.location) {
            this.displayMessage('Get location first...', 'warning')

            return
        }
        this._clearMessageBox()
        try {
            const route = await this.MapboxAPI.getRoute(
                this.location.geometry.coordinates,
                [event.params.lon, event.params.lat],
                this.selProfileTarget.value
            )
            console.log(route)
            const coordinates = route.geometry.coordinates

            this.map.getSource('route').setData(turfLineString(coordinates))
        } catch (error) {
            this.displayMessage(error, 'danger')
        }


        return
        const instructions = document.getElementById('instructions')
        const steps = route.legs[0].steps

        let tripInstructions = ''
        for (const step of steps) {
            tripInstructions += `<li>${step.maneuver.instruction}</li>`
        }
        instructions.innerHTML = `<p><strong>${t('Trip duration: {minutes} min', {minutes: Math.floor(route.duration / 60)})} 🚴 </strong></p><ol>${tripInstructions}</ol>`
    }

    async toggleRoutePoint(event) {
        const point = [event.params.lon, event.params.lat]
        const id = event.params.id

        if (event.target.checked) {
            this.optimizedRoutePoints.set(id, point)
        } else {
            this.optimizedRoutePoints.delete(id)
        }

        const result = await this._displayOptimizedRoute()

        if ('error' === result) {
            event.target.checked = false
            this.optimizedRoutePoints.delete(id)
        }
    }

    async _displayOptimizedRoute() {
        if (this.optimizedRoutePoints.size < 2) {
            return
        }

        const response = await this.MapboxAPI.getOptimizedRoute(this.optimizedRoutePoints.values(), this.selProfileTarget.value)

        if (response.code !== 'Ok') {
            const handleMessage =
                response.code === 'InvalidInput'
                    ? t('Refresh to start a new route. For more information: {url}', {url: 'https://docs.mapbox.com/api/navigation/optimization/#optimization-api-errors'})
                    : t('Try a different point.')
            alert(`${response.code} - ${response.message}\n\n${handleMessage}`)
            return 'error'
        } else {
            const routeGeoJSON = turfFeatureCollection([
                turfFeature(response.trips[0].geometry)
            ])
            this.map.getSource('route').setData(routeGeoJSON)
        }

        return 'ok'
    }

    hashCode(str) {
        // https://stackoverflow.com/posts/7616484/revisions
        let hash = 0,
            i, chr
        for (i = 0; i < str.length; i++) {
            chr = str.charCodeAt(i)
            hash = ((hash << 5) - hash) + chr
            hash |= 0 // Convert to 32bit integer
        }
        return hash
    }

    async nextLink(event) {
        const length = this.linkselectTarget.length
        const newVal = parseInt(this.linkselectTarget.value) + 1

        if (newVal < length - 1) {
            this.showDestination(newVal)
            this.map.getSource('route').setData(turfLineString([[0, 0], [0, 0]]))
            this.linkselectTarget.value = newVal
        } else {
            this.swal('Finished :)')
        }

        this._updateNextButtonText(newVal)
        await this._uploadCurrentPoint(newVal)
    }

    jumpToLink(e) {
        this._uploadCurrentPoint(this.linkselectTarget.value)
        this.showDestination(this.linkselectTarget.value)
    }

    async _uploadCurrentPoint(number) {

        const response = await this.MapDataLoader.uploadUserData({
            current_point: number
        })
        this._showResponse(response)
    }

    showDestination(id) {
        if (parseInt(id) === this.maxfieldData.links.length) {
            id = -1
        }
        if (id < 0) {
            this.destinationMarker.setLngLat([0, 0])
                .setPopup('')
            this.destination = null
            this._updateNextButtonText(id)

            return
        }

        const destination = this.maxfieldData.links[id]
        this.destination = turfPoint([destination.lon, destination.lat])

        this.map.panTo(this.destination.geometry.coordinates)

        let description = ''

        description += '<ol>'
        destination.links.forEach(link => {
            description += '<li>'
                + `<img src="/waypoint_thumb/${this.waypointIdMap[link.num].guid}"`
                + 'width="60px" height="60px" alt="thumbnail image">' + '&nbsp;'
                + link.name + '</li>'
        })
        description += '</ol>'

        const popupContent =
            `<b>${destination.name}</b>
             <button 
                class="btn btn-sm btn-outline-info"
                data-action="maxfield-play#getRoute"
                data-maxfield-play-lat-param="${destination.lat}"
                data-maxfield-play-lon-param="${destination.lon}"
             >Nav</button>
            <hr>${description}`

        const popup = new mapboxgl.Popup({offset: 25, maxWidth: '400px', markerId: id})
            .setHTML(popupContent)

        popup.on('open', (e) => {
            this._showLinkStar(e.target.options.markerId)
        })
        popup.on('close', (e) => {
            this._hideLinkStar()
        })
        const el = document.createElement('div')
        el.className = 'circle destinationMarker'
        el.innerHTML = (parseInt(id) + 1).toString()

        this.destinationMarker.remove()
        this.destinationMarker = new mapboxgl.Marker(el)
            .setLngLat(this.destination.geometry.coordinates)
            .setPopup(popup)
            .addTo(this.map)

        this._updateNextButtonText(id)
    }

    optionsBoxShow(event) {
        this.optionsBoxTriggerTarget.style.display = 'none'
        this.optionsBoxTarget.style.display = 'block'
    }

    optionsBoxHide(event) {
        this.optionsBoxTriggerTarget.style.display = 'block'
        this.optionsBoxTarget.style.display = 'none'
    }

    setStyle(event) {
        // No diff: merging the new style into the old one drops this page's own layers (the line, the
        // circles) without the style.load event that adds them again.
        this.map.setStyle('mapbox://styles/' + event.target.value, {diff: false})
        this._matchThemeToStyle(event.target.value)
    }

    /**
     * Gives the page the light or dark look of the map style, on this page only:
     * the theme saved for the other pages stays as it is.
     */
    _matchThemeToStyle(style) {
        const dark = DARK_MAP_STYLES.includes(style)
        document.documentElement.setAttribute('data-bs-theme', dark ? 'dark' : 'light')
    }

    setStyleConfig(event) {
        const x = 'showPointOfInterestLabels'
        this.map.setConfigProperty('basemap', x, false)
    }

    async uploadKeys(event) {
        const keys = this.keysTarget.value.trim()
        if (!keys) {
            this._showKeysError(t('Paste the key export first.'))

            return
        }

        let data
        try {
            const response = await this.MapDataLoader.uploadUserData({keys: keys})
            data = await response.json()
        } catch {
            this._showKeysError(t('The server could not read the keys. Try again, or reload the page.'))

            return
        }

        if (data['error']) {
            // Keep the text, so it can be fixed.
            this._showKeysError(data['error'])

            return
        }

        this.keysTarget.value = ''
        await this._loadUserData()
        await this.loadFarmLayer()

        this.modal.hide()
        this._showKeysError('')
        this.swal(data['result'])
    }

    async pasteKeys() {
        try {
            this.keysTarget.value = await navigator.clipboard.readText()
            this._showKeysError('')
        } catch {
            this._showKeysError(t('The browser did not allow reading the clipboard. Click into the field and press Ctrl+V.'))
        }

        this.keysTarget.focus()
    }

    async loadKeysFile(event) {
        const file = event.target.files[0]
        if (!file) {
            return
        }

        try {
            this.keysTarget.value = await file.text()
            this._showKeysError('')
        } catch {
            this._showKeysError(t('The file could not be read.'))
        }

        event.target.value = ''
    }

    /**
     * "At hand: 4 · Capsules: Red ×30, C0FFEE12 ×10" for the portal popup.
     */
    _formatKeyDetails(key) {
        const parts = []
        if (key.atHand !== null && key.atHand !== undefined) {
            parts.push(t('At hand') + ': ' + key.atHand)
        }
        if (key.capsules) {
            parts.push(t('Capsules') + ': ' + key.capsules)
        }

        return parts.length ? '<br><br>' + parts.join('<br>') : ''
    }

    _showKeysError(message) {
        this.errorMessageTarget.className = message ? 'alert alert-danger mt-2 mb-0' : ''
        this.errorMessageTarget.innerText = message
    }

    setMode({params: {mode}}) {
        this._setMode(mode)
    }

    /**
     * Shows the items of one mode and hides those of the other.
     * Farm: the portals with their keys, the counter, the portals in reach and the farm buttons in the menu.
     * Link: the link list with the Next button, the destination, the line to it and the distance bar.
     */
    _setMode(mode) {
        if ('farm' !== mode && 'link' !== mode) {
            alert(t('Invalid mode'))

            return
        }

        this.mode = mode
        const farm = 'farm' === mode

        this.btnModeFarmTarget.checked = farm
        this.btnModeLinkTarget.checked = !farm

        this._toggleLayer('farm', farm ? 'block' : 'none')
        if (farm) {
            this._checkShowDone()
            this.updateFarmCounter()
        }
        this.farmOptionsTarget.style.display = farm ? '' : 'none'
        this.farmCounterTarget.style.display = farm ? '' : 'none'

        this.playControl.style.display = farm ? 'none' : ''
        this.distanceBarControl.style.display = farm ? 'none' : ''
        this.destinationMarker.getElement().style.display = farm ? 'none' : ''
        this.destinationMarker.getPopup()?.remove()
        this._hideLinkStar()

        document.querySelectorAll('.mapboxgl-popup').forEach(popup => popup.remove())

        this.updateObjects()
        if (!this.location) {
            // updateObjects() needs a location; without one there is no line or distance to clear.
            this.map.getSource('trace')?.setData(turfLineString([[0, 0], [0, 0]]))
            this.map.getSource('circle')?.setData(turfCircle([0, 0], .04))
        }
    }

    toggleCenter(event) {
        if (!this.location) {
            alert(t('Get location first'))
            return
        }
        this.centerLocation = !this.centerLocation;

        if (true === this.centerLocation) {
            event.currentTarget.classList.add('button-toggle-selected')
            event.currentTarget.classList.remove('button-toggle')
        } else {
            event.currentTarget.classList.remove('button-toggle-selected')
            event.currentTarget.classList.add('button-toggle')
        }
    }

    /**
     * Turns the map with the direction the user faces (compass), or, on devices without a compass,
     * with the direction of travel that the GPS reports while moving.
     */
    async toggleHeading(event) {
        const button = event.currentTarget

        if (this.trackHeading) {
            this._stopHeading()
            this._setToggleButton(button, false)
            this.map.easeTo({bearing: 0, duration: 300})

            return
        }

        // iOS (and some other browsers) ask for permission, and only from a user gesture.
        let compassAllowed = true
        if ('undefined' !== typeof DeviceOrientationEvent && 'function' === typeof DeviceOrientationEvent.requestPermission) {
            try {
                compassAllowed = 'granted' === await DeviceOrientationEvent.requestPermission()
            } catch (err) {
                console.log('error', err)
                compassAllowed = false
            }
        }

        this.trackHeading = true
        this.hasCompass = false
        this._setToggleButton(button, true)

        if (compassAllowed) {
            this.headingEvent = 'ondeviceorientationabsolute' in window ? 'deviceorientationabsolute' : 'deviceorientation'
            window.addEventListener(this.headingEvent, this.onDeviceOrientation)
        }

        // Without compass readings, onLocationFound() turns the map with the direction of travel.
        this.headingCheckHandle = setTimeout(() => {
            if (this.trackHeading && false === this.hasCompass) {
                this.displayMessage(t('No compass found: the map turns with your direction of travel while you move.'), 'info')
                setTimeout(() => this._clearMessageBox(), 6000)
            }
        }, compassAllowed ? 3000 : 0)
    }

    onDeviceOrientation = (event) => {
        let heading = null

        if ('number' === typeof event.webkitCompassHeading) {
            // iOS
            heading = event.webkitCompassHeading
        } else if ((event.absolute || 'deviceorientationabsolute' === event.type) && null !== event.alpha) {
            heading = 360 - event.alpha
        }

        if (null === heading) {
            return
        }

        this.hasCompass = true

        // The compass measures from the top of the device; in landscape the top of the screen is a side of it.
        this._rotateToHeading(heading + (screen.orientation?.angle ?? 0))
    }

    _stopHeading() {
        this.trackHeading = false
        clearTimeout(this.headingCheckHandle)
        if (this.headingEvent) {
            window.removeEventListener(this.headingEvent, this.onDeviceOrientation)
            this.headingEvent = null
        }
    }

    _rotateToHeading(heading) {
        // Leave the map alone while the user moves it.
        if (false === this.trackHeading || this.isBusy) {
            return
        }

        heading = ((heading % 360) + 360) % 360

        // Compass events come many times a second: skip small and too frequent changes.
        const change = Math.abs(((heading - this.map.getBearing()) % 360 + 540) % 360 - 180)
        const now = Date.now()
        if (change < 2 || now - this.lastHeadingUpdate < 100) {
            return
        }
        this.lastHeadingUpdate = now

        const options = {bearing: heading, duration: 100, easing: x => x}
        // A new camera move stops the one that centers the map, so center here as well.
        if (this.centerLocation && this.location) {
            options.center = this.location.geometry.coordinates
        }

        this.map.easeTo(options)
    }

    _setToggleButton(button, state) {
        button.classList.toggle('button-toggle-selected', state)
        button.classList.toggle('button-toggle', !state)
    }

    showModal() {
        if (this.isFullscreen) {
            document.exitFullscreen()
        }
        this._showKeysError('')
        this.modal.show()
    }

    _clearLayers() {
        Object.keys(this.markers).forEach(function (key, index) {
            this._toggleLayer(key, 'none')
        }.bind(this))
    }

    _toggleLayer(name, value) {
        this.markers[name].forEach((e) => {
            e._element.style.display = value
        })
    }

    _removeLayer(name) {
        this.markers[name].forEach((e) => {
            e.remove()
        })
    }

    startDrag() {
        this.isBusy = true
    }

    endDrag() {
        if (null !== this.dragHandle) {
            clearTimeout(this.dragHandle)
        }

        this.dragHandle = setTimeout(
            function () {
                this.isBusy = false
            }.bind(this),
            3000
        )
    }

    async _loadUserData() {
        const response = await this.MapDataLoader.getUserData()
        const data = await response.json();

        if (200 === response.status) {
            this.userData.keys = 'keys' in data ? data['keys'] : []
            this.userData.current_point = 'current_point' in data ? data['current_point'] : null
            this.userData.farm_done = 'farm_done' in data ? data['farm_done'] : []
        } else {
            alert(data)
            this.userData.keys = []
            this.userData.current_point = null
            this.userData.farm_done = []
        }
    }

    async clearUserData() {
        Swal.fire({
            title: t('Clearing...'),
            text: t('Please wait'),
            imageUrl: "/images/loading.gif",
            showConfirmButton: false,
            allowOutsideClick: false
        })
        const response = await this.MapDataLoader.clearUserData()
        if (response.ok) {
            await this._loadUserData()
            await this.loadFarmLayer()
            setTimeout(function () {
                Swal.fire({
                    title: t('Your progress has been cleared!'),
                    icon: 'success',
                    timer: 2000,
                    showConfirmButton: false
                })
            }, 500)
        } else {
            let error = t('An error occurred!')
            try {
                const data = await response.json();
                if (data['error']) {
                    error = data['error']
                }
            } catch (e) {
                error = t('Invalid JSON string received')
            }
            setTimeout(function () {
                Swal.fire({
                    title: error,
                    icon: 'error',
                    timer: 2000,
                    showConfirmButton: false
                })
            }, 500)
        }
    }

    swal(message) {
        if (this.isFullscreen) {
            document.exitFullscreen()
        }
        Swal.fire(message)
    }

    _updateNextButtonText(newVal) {
        const element = document.getElementById('btnNext')

        if (newVal < 0) {
            element.innerText = t('Start...');
        } else {
            const length = this.linkselectTarget.length
            const missing = length - newVal - 2
            if (-1 === missing) {
                element.innerText = t('Finished!')
            } else if (0 === missing) {
                element.innerText = t('LAST!!!');
            } else {
                element.innerText = t('Next ({count})', {count: length - newVal - 2})
            }
        }
    }

    _hideLinkStar() {
        if (this.map.getLayer('link-star')) {
            this.map.removeLayer('link-star');
            this.map.removeSource('link-star');
            this.markers.linkstar.forEach(marker => marker.remove())
        }
    }

    _showLinkStar(markerId) {
        const marker = this.maxfieldData.links[markerId]
        const center = [marker.lon, marker.lat]
        const lines = []
        this.markers.linkstar = []
        this.maxfieldData.links[markerId].links.forEach(link => {
            const point = this.maxfieldData.waypoints[link.num]
            const to = [point.lon, point.lat]
            lines.push(turfLineString([center, to]))

            const el = document.createElement('div')
            el.style.backgroundImage = 'url(/waypoint_thumb/' + this.waypointIdMap[link.num].guid + ')'
            el.style.width = '50px'
            el.style.height = '50px'

            const marker = new mapboxgl.Marker(el)
                .setLngLat(to)
                .setPopup(new mapboxgl.Popup().setHTML('<b>' + point.name + '</b><br>' + point.description))
                .addTo(this.map)
            this.markers.linkstar.push(marker)
        })
        this.map.addSource('link-star', {
            'type': 'geojson',
            'data': turfFeatureCollection(lines)
        });

        this.map.addLayer(this.MapObjects.linkStar());
    }
}
