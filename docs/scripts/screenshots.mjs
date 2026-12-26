/**
 * Takes the screenshots for the documentation from a running Maxfielder (the local dev server by default),
 * in English (public/screenshots/en/), German (de/) and Spanish (es/), light and dark.
 * The play pages are taken at phone size, the others at desktop size.
 *
 * Needs a dev environment (bin/start) with portals and at least one finished plan, and Google Chrome.
 * It signs in with the dev login form, which works only in the dev environment.
 *
 *     npm run screenshots                       # all shots, all languages, both themes
 *     npm run screenshots -- --only play-farm   # one shot
 *     npm run screenshots -- --lang en --theme light
 *
 * Settings (environment variables):
 *     SHOT_BASE_URL  the app, default https://127.0.0.1:8000
 *     SHOT_USER      identifier of the user to sign in as, default admin
 *     SHOT_PLAN      path of the plan to show, default the newest plan on the home page
 *     CHROME         path of Chrome, default /usr/bin/google-chrome-stable
 */
import {chromium} from 'playwright-core'
import {mkdir} from 'node:fs/promises'
import {dirname, join} from 'node:path'
import {fileURLToPath} from 'node:url'
import {parseArgs} from 'node:util'

const DOCS = join(dirname(fileURLToPath(import.meta.url)), '..')
const OUT = join(DOCS, 'public/screenshots')

const BASE_URL = process.env.SHOT_BASE_URL ?? 'https://127.0.0.1:8000'
const USER = process.env.SHOT_USER ?? 'admin'
const CHROME = process.env.CHROME ?? '/usr/bin/google-chrome-stable'

const PHONE = {
    viewport: {width: 390, height: 844}, deviceScaleFactor: 2, isMobile: true, hasTouch: true,
    // The play shots set a fake position (see playMode())
    permissions: ['geolocation'], geolocation: {latitude: 0, longitude: 0},
}
const DESKTOP = {viewport: {width: 1280, height: 800}, deviceScaleFactor: 1}

// Mapbox draws the map after the page has loaded: give it time to load the tiles.
const MAP_SETTLE_MS = 4000

const {values: args} = parseArgs({
    options: {
        only: {type: 'string', multiple: true},
        lang: {type: 'string', multiple: true},
        theme: {type: 'string', multiple: true},
    },
})

// Map styles to match the light and dark look of the page
const MAP_STYLES = {light: 'mapbox/streets-v12', dark: 'mapbox/navigation-night-v1'}

const METERS_PER_DEGREE = 111320

/**
 * Where the agent stands in a play shot, from the plan's data:
 * farm: next to the portal closest to the middle of the plan, so some portals are in reach;
 * link: 60 m south of the first link portal, so the line and the distance bar show.
 */
async function agentPosition(page, mode) {
    const data = await page.evaluate(async () => {
        const urls = JSON.parse(document.querySelector('[data-maxfield-play-urls-value]').dataset.maxfieldPlayUrlsValue)
        const response = await fetch(urls.get_data)

        return (await response.json()).jsonData
    })

    if ('link' === mode) {
        const link = data.links[0]

        return {latitude: link.lat - 60 / METERS_PER_DEGREE, longitude: link.lon}
    }

    const points = data.waypoints
    const lat = points.reduce((sum, p) => sum + p.lat, 0) / points.length
    const lon = points.reduce((sum, p) => sum + p.lon, 0) / points.length
    const middle = points.reduce((best, p) =>
        Math.hypot(p.lat - lat, p.lon - lon) < Math.hypot(best.lat - lat, best.lon - lon) ? p : best)

    return {latitude: middle.lat - 10 / METERS_PER_DEGREE, longitude: middle.lon}
}

/**
 * Sets the map style of the play page, picks a mode ('farm' or 'link'), puts the agent on the map
 * (a fake GPS position) and shows all: the portals in farm mode, the agent and the link portal in link mode.
 */
async function playMode(page, theme, mode) {
    // The page picks its own mode when the map has loaded: wait for that first.
    await page.locator('#groupSelect').waitFor({state: 'attached'})
    await page.waitForTimeout(1000)
    await page.evaluate(({style, mode}) => {
        const select = document.getElementById('selStyle')
        select.value = style
        select.dispatchEvent(new Event('change'))
        document.getElementById('farm' === mode ? 'btnradio1' : 'btnradio2').click()
        if ('link' === mode) {
            // The first link portal
            const links = document.getElementById('groupSelect')
            links.value = '0'
            links.dispatchEvent(new Event('change'))
        }
    }, {style: MAP_STYLES[theme], mode})

    await page.context().setGeolocation(await agentPosition(page, mode))
    await page.locator('.mapboxgl-ctrl-geolocate').click()
    await page.waitForTimeout(2000)
    await page.locator('[data-action="maxfield-play#zoomAll"]').click()
    await page.waitForTimeout(MAP_SETTLE_MS)
}

/** Opens the menu of the play page (it opens when the pointer moves onto its button). */
async function openPlayMenu(page) {
    await page.evaluate(() => {
        document.querySelector('[data-maxfield-play-target="optionsBoxTrigger"]').style.display = 'none'
        document.querySelector('[data-maxfield-play-target="optionsBox"]').style.display = 'block'
    })
}

/** Taps a farm portal near the middle of the screen, so its popup opens. */
async function openFarmPopup(page) {
    const box = await page.evaluate(() => {
        const middle = {x: innerWidth / 2, y: innerHeight / 2}
        let best = null
        for (const marker of document.querySelectorAll('.farm-layer')) {
            const r = marker.getBoundingClientRect()
            const d = Math.hypot(r.x + r.width / 2 - middle.x, r.y + r.height / 2 - middle.y)
            if (!best || d < best.d) {
                best = {d, x: r.x + r.width / 2, y: r.y + r.height / 2}
            }
        }

        return best
    })
    await page.mouse.click(box.x, box.y)
    await page.waitForTimeout(1500)
}

const play = plan => `/maxfield/play/${plan}`

const SHOTS = [
    // The play page, on a phone
    {name: 'play-farm', device: PHONE, path: play, prepare: (page, theme) => playMode(page, theme, 'farm')},
    {name: 'play-link', device: PHONE, path: play, prepare: (page, theme) => playMode(page, theme, 'link')},
    {
        name: 'play-farm-popup', device: PHONE, path: play,
        prepare: async (page, theme) => {
            await playMode(page, theme, 'farm')
            await openFarmPopup(page)
        },
    },
    {
        name: 'play-link-popup', device: PHONE, path: play,
        prepare: async (page, theme) => {
            await playMode(page, theme, 'link')
            await page.locator('.circle.destinationMarker').click()
            await page.waitForTimeout(MAP_SETTLE_MS)
        },
    },
    {
        name: 'play-menu', device: PHONE, path: play,
        prepare: async (page, theme) => {
            await playMode(page, theme, 'farm')
            await openPlayMenu(page)
        },
    },
    {
        name: 'play-keys', device: PHONE, path: play,
        prepare: async (page, theme) => {
            await playMode(page, theme, 'farm')
            await openPlayMenu(page)
            await page.locator('[data-maxfield-play-target="btnUploadKeys"]').click()
            await page.waitForTimeout(800)
        },
    },

    // The other pages, on a desktop
    {name: 'home', device: DESKTOP, path: () => '/'},
    {name: 'plan', device: DESKTOP, path: () => '/maxfield/plan', prepare: selectPortals},
    {
        name: 'plan-dialog', device: DESKTOP, path: () => '/maxfield/plan',
        prepare: async page => {
            await selectPortals(page)
            await page.getByRole('button', {name: 'MaxField'}).click()
            await page.fill('#build_name', 'Atacames')
            await page.waitForTimeout(800)
        },
    },
    {name: 'result', device: DESKTOP, path: plan => `/maxfield/show/${plan}`},
    {
        name: 'profile', device: DESKTOP, path: () => '/profile',
        prepare: async page => {
            // Not the user's own token and name
            await page.evaluate(() => {
                document.querySelectorAll('input[name$="[mapboxApiKey]"], input[name$="[agentName]"]')
                    .forEach(input => input.value = '')
            })
            await page.waitForTimeout(MAP_SETTLE_MS)
        },
    },
    {name: 'import', device: DESKTOP, path: () => '/import'},
]

/** Draws a selection rectangle across the middle of the plan map. */
async function selectPortals(page) {
    await page.waitForTimeout(MAP_SETTLE_MS)
    await page.locator('#selectRect').click()
    const {width, height} = page.viewportSize()
    await page.mouse.move(width * 0.3, height * 0.3)
    await page.mouse.down()
    await page.mouse.move(width * 0.7, height * 0.75, {steps: 10})
    await page.mouse.up()
    await page.waitForTimeout(1500)
}

async function signIn(context) {
    const page = await context.newPage()
    await page.goto(`${BASE_URL}/login`)
    await page.fill('input[name="identifier"]', USER)
    await Promise.all([page.waitForURL(url => !url.pathname.startsWith('/login')), page.click('form button[type="submit"]')])
    await page.close()
}

async function findPlan(context) {
    if (process.env.SHOT_PLAN) {
        return process.env.SHOT_PLAN
    }
    const page = await context.newPage()
    await page.goto(`${BASE_URL}/`)
    const href = await page.locator('a[href*="/maxfield/play/"]').first().getAttribute('href')
    await page.close()
    if (!href) {
        throw new Error('No plan found on the home page: set SHOT_PLAN.')
    }

    return href.split('/').pop()
}

async function main() {
    const langs = args.lang ?? ['en', 'de', 'es']
    const themes = args.theme ?? ['light', 'dark']
    const shots = SHOTS.filter(shot => !args.only || args.only.includes(shot.name))

    for (const lang of langs) {
        // Chrome labels some controls, like the file chooser, in its own language: one browser per language.
        const browser = await chromium.launch({
            executablePath: CHROME, args: [`--lang=${lang}`], env: {...process.env, LANGUAGE: lang},
        })
        try {
            for (const theme of themes) {
                for (const shot of shots) {
                    // The browser's language too: it labels some controls, like the file chooser.
                    const context = await browser.newContext({
                        ...shot.device, ignoreHTTPSErrors: true, colorScheme: theme, locale: lang,
                    })
                    await context.addInitScript(theme => {
                        localStorage.setItem('theme', theme)
                        // The Symfony debug toolbar of the dev environment, and the Calc menu link (not documented)
                        document.addEventListener('DOMContentLoaded', () => {
                            const style = document.createElement('style')
                            style.textContent = '.sf-toolbar, .sf-minitoolbar, a.nav-link[href$="/portalcalc"] { display: none !important; }'
                            document.head.append(style)
                        })
                    }, theme)
                    await signIn(context)

                    const page = await context.newPage()
                    await page.goto(`${BASE_URL}/locale/${lang}`)
                    const plan = await findPlan(context)
                    await page.goto(BASE_URL + shot.path(plan))
                    await page.waitForLoadState('load')
                    await page.waitForTimeout(MAP_SETTLE_MS)
                    if (shot.prepare) {
                        await shot.prepare(page, theme)
                    }

                    const file = join(OUT, lang, `${shot.name}-${theme}.jpg`)
                    await mkdir(dirname(file), {recursive: true})
                    await page.screenshot({path: file, type: 'jpeg', quality: 82})
                    console.log(file)
                    await context.close()
                }
            }
        } finally {
            await browser.close()
        }
    }
}

await main()
