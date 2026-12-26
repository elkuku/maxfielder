import Swal from 'sweetalert2'

/**
 * SweetAlert2 dialogs in the page's light or dark look. SweetAlert2 has both, but doesn't know Bootstrap's
 * theme (data-bs-theme on <html>), so it is picked here each time a dialog opens: the play page changes it
 * with the map style.
 */
export default {
    fire(options) {
        if ('string' === typeof options) {
            options = {title: options}
        }
        const dark = 'dark' === document.documentElement.getAttribute('data-bs-theme')

        return Swal.fire({theme: dark ? 'dark' : 'light', ...options})
    },
}
