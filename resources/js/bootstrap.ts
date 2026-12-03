import axios from 'axios'

// ── Axios baseline headers ────────────────────────────────────────────────────
// Tells Laravel this is an XHR request (needed for redirectResponse detection).
axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest'

// ── CSRF strategy ─────────────────────────────────────────────────────────────
// Axios natively reads the `XSRF-TOKEN` cookie (set fresh by Laravel's
// VerifyCsrfToken middleware on every response) and sends it as the
// `X-XSRF-TOKEN` request header. Laravel decrypts that header server-side.
//
// This is the DYNAMIC path — the cookie is updated after every page visit, so
// subsequent axios.patch/post calls always use the current session's token even
// if the session was regenerated in between (e.g. after a long idle period).
//
// Inertia's own router uses this same cookie mechanism independently, so no
// extra work is needed for router.post/patch/delete calls.
//
// Axios defaults are already:
//   xsrfCookieName: 'XSRF-TOKEN'
//   xsrfHeaderName: 'X-XSRF-TOKEN'
// — but we spell them out explicitly for clarity.
axios.defaults.xsrfCookieName = 'XSRF-TOKEN'
axios.defaults.xsrfHeaderName = 'X-XSRF-TOKEN'

// ── Graceful 419 handling ─────────────────────────────────────────────────────
// A 419 (Page Expired) means the CSRF token in the request doesn't match the
// one in the server session. This happens when:
//   • The session expired (idle > SESSION_LIFETIME minutes)
//   • The user opened the page in multiple tabs and one tab regenerated the
//     session token
//
// Reloading would fix the token but throw away everything typed into the form.
// Instead: load the current page in the background (which renews the token
// cookie) and send the request once more. Laravel rejects a 419 before doing
// anything, so this can never save something twice.
//
// If that background load ends on the login page, the person really is signed
// out. Then nothing is retried: the page stays as it is and the dashboard says
// so (see useRequestErrors).
axios.interceptors.response.use(
    (response) => response,
    async (error) => {
        const config = error.config
        if (error.response?.status !== 419 || !config || config.retriedWithFreshToken) {
            return Promise.reject(error)
        }

        try {
            const here = await fetch(window.location.href, { credentials: 'same-origin' })
            const signedOut = here.redirected && new URL(here.url).pathname === '/login'
            if (!here.ok || signedOut) return Promise.reject(error)
        } catch {
            return Promise.reject(error)
        }

        return axios({ ...config, retriedWithFreshToken: true })
    },
)

window.axios = axios
