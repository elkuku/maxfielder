import {Controller} from '@hotwired/stimulus'
import mapboxgl from 'mapbox-gl'

import 'mapbox-gl/dist/mapbox-gl.css'
import '../styles/map/edit.css'
import {t} from '../lib/i18n.js'

/*
 * Admin map of all waypoints, clustered. Clicking a waypoint loads its info into a popup.
 */
/* stimulusFetch: 'lazy' */
export default class extends Controller {
    static values = {
        token: String,
        waypointsUrl: String,
        infoUrl: String,
    }

    map = null

    connect() {
        mapboxgl.accessToken = this.tokenValue

        this.map = new mapboxgl.Map({
            container: this.element,
            style: 'mapbox://styles/mapbox/streets-v12',
            center: [0, 0],
            zoom: 2,
        })

        // The page CSS can arrive after the map measured its container: follow its size.
        new ResizeObserver(() => this.map.resize()).observe(this.map.getContainer())

        this.map.addControl(new mapboxgl.NavigationControl(), 'top-left')
        this.map.addControl(new mapboxgl.FullscreenControl(), 'top-left')

        this.map.on('load', () => this.loadWaypoints())
    }

    disconnect() {
        this.map?.remove()
    }

    async loadWaypoints() {
        const response = await fetch(this.waypointsUrlValue)
        const waypoints = await response.json()

        this.map.addSource('waypoints', {
            type: 'geojson',
            data: {
                type: 'FeatureCollection',
                features: waypoints.map((waypoint) => ({
                    type: 'Feature',
                    geometry: {type: 'Point', coordinates: [waypoint.lng, waypoint.lat]},
                    properties: {id: waypoint.id, name: waypoint.name},
                })),
            },
            cluster: true,
            clusterMaxZoom: 15,
            clusterRadius: 50,
        })

        this.map.addLayer({
            id: 'clusters',
            type: 'circle',
            source: 'waypoints',
            filter: ['has', 'point_count'],
            paint: {
                'circle-color': ['step', ['get', 'point_count'], '#51bbd6', 20, '#f1c40f', 100, '#f28cb1'],
                'circle-radius': ['step', ['get', 'point_count'], 16, 20, 22, 100, 28],
                'circle-stroke-width': 2,
                'circle-stroke-color': '#ffffff',
            },
        })

        this.map.addLayer({
            id: 'cluster-count',
            type: 'symbol',
            source: 'waypoints',
            filter: ['has', 'point_count'],
            layout: {
                'text-field': ['get', 'point_count_abbreviated'],
                'text-size': 12,
            },
        })

        this.map.addLayer({
            id: 'waypoints',
            type: 'circle',
            source: 'waypoints',
            filter: ['!', ['has', 'point_count']],
            paint: {
                'circle-color': '#0d6efd',
                'circle-radius': 7,
                'circle-stroke-width': 2,
                'circle-stroke-color': '#ffffff',
            },
        })

        this.map.on('click', 'clusters', (event) => this.zoomIntoCluster(event))
        this.map.on('click', 'waypoints', (event) => this.showInfo(event))

        for (const layer of ['clusters', 'waypoints']) {
            this.map.on('mouseenter', layer, () => this.map.getCanvas().style.cursor = 'pointer')
            this.map.on('mouseleave', layer, () => this.map.getCanvas().style.cursor = '')
        }

        this.fitToWaypoints(waypoints)
    }

    fitToWaypoints(waypoints) {
        if (!waypoints.length) {
            return
        }

        const bounds = new mapboxgl.LngLatBounds()
        waypoints.forEach((waypoint) => bounds.extend([waypoint.lng, waypoint.lat]))

        this.map.fitBounds(bounds, {padding: 40, maxZoom: 15, duration: 0})
    }

    zoomIntoCluster(event) {
        const feature = this.map.queryRenderedFeatures(event.point, {layers: ['clusters']})[0]

        this.map.getSource('waypoints').getClusterExpansionZoom(
            feature.properties.cluster_id,
            (error, zoom) => {
                if (!error) {
                    this.map.easeTo({center: feature.geometry.coordinates, zoom})
                }
            }
        )
    }

    async showInfo(event) {
        const feature = event.features[0]

        const popup = new mapboxgl.Popup({maxWidth: 'none'})
            .setLngLat(feature.geometry.coordinates)
            .setText(t('Loading...'))
            .addTo(this.map)

        const response = await fetch(this.infoUrlValue.replace('__ID__', feature.properties.id))
        popup.setHTML(await response.text())
    }
}
