import {defineConfig, type DefaultTheme} from 'vitepress'

/** The nav and sidebars of a language; `prefix` is its folder, e.g. '/de'. */
function themeConfig(prefix: string, t: {
    guide: string
    play: string
    developers: string
    gettingStarted: string
    planning: string
    result: string
    profile: string
    importPortals: string
    playOnPhone: string
    farm: string
    link: string
    developerGuide: string
}): DefaultTheme.Config {
    const guide: DefaultTheme.SidebarItem[] = [
        {
            text: t.guide,
            items: [
                {text: t.gettingStarted, link: `${prefix}/guide/`},
                {text: t.planning, link: `${prefix}/guide/plan`},
                {text: t.result, link: `${prefix}/guide/result`},
                {text: t.profile, link: `${prefix}/guide/profile`},
                {text: t.importPortals, link: `${prefix}/guide/import`},
            ],
        },
        {
            text: t.play,
            items: [
                {text: t.playOnPhone, link: `${prefix}/play/`},
                {text: t.farm, link: `${prefix}/play/farm`},
                {text: t.link, link: `${prefix}/play/link`},
            ],
        },
    ]

    return {
        nav: [
            {text: t.guide, link: `${prefix}/guide/`, activeMatch: `${prefix}/guide/`},
            {text: t.play, link: `${prefix}/play/`, activeMatch: `${prefix}/play/`},
            {text: t.developers, link: `${prefix}/developers/`, activeMatch: `${prefix}/developers/`},
        ],
        sidebar: {
            [`${prefix}/guide/`]: guide,
            [`${prefix}/play/`]: guide,
            [`${prefix}/developers/`]: [
                {text: t.developers, items: [{text: t.developerGuide, link: `${prefix}/developers/`}]},
            ],
        },
    }
}

// Published on GitHub Pages at https://elkuku.github.io/maxfielder/, next to the test coverage
// (see .github/workflows/pages.yml)
export default defineConfig({
    title: 'Maxfielder',
    base: '/maxfielder/',
    cleanUrls: true,
    lastUpdated: true,
    head: [['link', {rel: 'icon', type: 'image/svg+xml', href: '/maxfielder/logo.svg'}]],
    srcExclude: ['scripts/**'],
    // Added by the workflow next to the docs
    ignoreDeadLinks: [/^\/(coverage|status)\//],

    locales: {
        root: {
            label: 'English',
            lang: 'en-US',
            description: 'Plan Ingress fields at home and play them on the ground, step by step on your phone.',
            themeConfig: {
                ...themeConfig('', {
                    guide: 'Guide',
                    play: 'Play',
                    developers: 'Developers',
                    gettingStarted: 'Getting started',
                    planning: 'Planning a maxfield',
                    result: 'The result',
                    profile: 'Your profile',
                    importPortals: 'Importing portals',
                    playOnPhone: 'Playing on your phone',
                    farm: 'Farm mode',
                    link: 'Link mode',
                    developerGuide: 'Running Maxfielder',
                }),
                footer: {message: 'Maxfielder is not affiliated with Niantic Spatial or Ingress.'},
            },
        },
        de: {
            label: 'Deutsch',
            lang: 'de-DE',
            link: '/de/',
            description: 'Ingress-Felder zu Hause planen und draußen Schritt für Schritt auf dem Handy spielen.',
            themeConfig: {
                ...themeConfig('/de', {
                    guide: 'Anleitung',
                    play: 'Spielen',
                    developers: 'Entwickler',
                    gettingStarted: 'Erste Schritte',
                    planning: 'Ein Maxfield planen',
                    result: 'Das Ergebnis',
                    profile: 'Dein Profil',
                    importPortals: 'Portale importieren',
                    playOnPhone: 'Auf dem Handy spielen',
                    farm: 'Farmen',
                    link: 'Linken',
                    developerGuide: 'Maxfielder betreiben',
                }),
                footer: {message: 'Maxfielder steht in keiner Verbindung zu Niantic Spatial oder Ingress.'},
                outline: {label: 'Auf dieser Seite'},
                docFooter: {prev: 'Zurück', next: 'Weiter'},
                lastUpdated: {text: 'Zuletzt geändert'},
                returnToTopLabel: 'Nach oben',
                sidebarMenuLabel: 'Menü',
                darkModeSwitchLabel: 'Farbschema',
                lightModeSwitchTitle: 'Helles Farbschema',
                darkModeSwitchTitle: 'Dunkles Farbschema',
                langMenuLabel: 'Sprache',
                notFound: {title: 'Seite nicht gefunden', quote: '', linkText: 'Zur Startseite'},
            },
        },
        es: {
            label: 'Español',
            lang: 'es-ES',
            link: '/es/',
            description: 'Planifica campos de Ingress en casa y juégalos en la calle, paso a paso en tu móvil.',
            themeConfig: {
                ...themeConfig('/es', {
                    guide: 'Guía',
                    play: 'Jugar',
                    developers: 'Desarrolladores',
                    gettingStarted: 'Primeros pasos',
                    planning: 'Planificar un maxfield',
                    result: 'El resultado',
                    profile: 'Tu perfil',
                    importPortals: 'Importar portales',
                    playOnPhone: 'Jugar en el móvil',
                    farm: 'Modo farmear',
                    link: 'Modo enlazar',
                    developerGuide: 'Instalar Maxfielder',
                }),
                footer: {message: 'Maxfielder no está afiliado a Niantic Spatial ni a Ingress.'},
                outline: {label: 'En esta página'},
                docFooter: {prev: 'Anterior', next: 'Siguiente'},
                lastUpdated: {text: 'Última actualización'},
                returnToTopLabel: 'Volver arriba',
                sidebarMenuLabel: 'Menú',
                darkModeSwitchLabel: 'Tema',
                lightModeSwitchTitle: 'Tema claro',
                darkModeSwitchTitle: 'Tema oscuro',
                langMenuLabel: 'Idioma',
                notFound: {title: 'Página no encontrada', quote: '', linkText: 'Ir al inicio'},
            },
        },
    },

    themeConfig: {
        logo: '/logo.svg',
        socialLinks: [{icon: 'github', link: 'https://github.com/elkuku/maxfielder'}],
        search: {
            provider: 'local',
            options: {
                locales: {
                    de: {
                        translations: {
                            button: {buttonText: 'Suchen', buttonAriaLabel: 'Suchen'},
                            modal: {
                                noResultsText: 'Keine Ergebnisse für',
                                resetButtonTitle: 'Suche zurücksetzen',
                                footer: {selectText: 'auswählen', navigateText: 'navigieren', closeText: 'schließen'},
                            },
                        },
                    },
                    es: {
                        translations: {
                            button: {buttonText: 'Buscar', buttonAriaLabel: 'Buscar'},
                            modal: {
                                noResultsText: 'No hay resultados para',
                                resetButtonTitle: 'Borrar la búsqueda',
                                footer: {selectText: 'seleccionar', navigateText: 'navegar', closeText: 'cerrar'},
                            },
                        },
                    },
                },
            },
        },
    },
})
