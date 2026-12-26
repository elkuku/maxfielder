/*
 * Texts of the JavaScript controllers in the user's language. The page puts the
 * translations of the "js" domain (translations/js.*.yaml) into #js-translations;
 * the English text is the key and the fallback.
 */
let catalog = null

function load() {
    if (null === catalog) {
        try {
            catalog = JSON.parse(document.getElementById('js-translations')?.textContent || '{}')
        } catch {
            catalog = {}
        }
    }

    return catalog
}

export function t(message, parameters = {}) {
    let text = load()[message] ?? message

    for (const [name, value] of Object.entries(parameters)) {
        text = text.replaceAll(`{${name}}`, value)
    }

    return text
}

export function locale() {
    return document.documentElement.lang || 'en'
}
