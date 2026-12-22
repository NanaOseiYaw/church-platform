import { computed, reactive } from 'vue'
import type { ChurchSeo } from '@/types'

/**
 * Cookie consent, kept in the visitor's own browser (localStorage), never on
 * the server.
 *
 * Dutch law (Telecommunicatiewet art. 11.7a) and the GDPR allow non-essential
 * cookies only after the visitor agrees, and refusing must be as easy as
 * agreeing. So:
 *   - The session and XSRF cookies the site needs to work are always set.
 *   - Analytics (Google Analytics, Microsoft Clarity) loads only after "Accept".
 *   - External videos (YouTube, Vimeo) load only when the visitor presses play,
 *     or after they chose to always allow them.
 *
 * `null` means "not asked yet". It is never treated as a yes.
 */

export interface ConsentChoice {
    analytics: boolean | null
    media: boolean
}

interface StoredConsent extends ConsentChoice {
    v: number
    at: string
}

const STORAGE_KEY = 'cookie-consent'
/** Bump when the purposes change, so every visitor is asked again. */
const VERSION = 1

const GA_ID      = /^G-[A-Z0-9]{4,20}$/
const CLARITY_ID = /^[a-z0-9]{6,20}$/

function read(): StoredConsent | null {
    if (typeof window === 'undefined') return null
    try {
        const parsed = JSON.parse(window.localStorage.getItem(STORAGE_KEY) ?? 'null')
        return parsed && parsed.v === VERSION ? parsed : null
    } catch {
        return null
    }
}

const state = reactive({
    stored: read() as StoredConsent | null,
    settingsOpen: false,
})

const loaded = { ga: false, clarity: false }

/** The analytics IDs this church has set, if they are valid. */
export function analyticsIds(seo: ChurchSeo | undefined | null) {
    const ga      = (seo?.google_analytics_id ?? '').trim()
    const clarity = (seo?.clarity_id ?? '').trim()
    return {
        ga:      GA_ID.test(ga) ? ga : null,
        clarity: CLARITY_ID.test(clarity) ? clarity : null,
    }
}

/** Remove the cookies analytics may have set, after consent is withdrawn. */
function clearAnalyticsCookies() {
    const names = document.cookie.split(';').map(c => c.split('=')[0].trim())
    const host  = window.location.hostname
    const bare  = host.replace(/^www\./, '')
    for (const name of names) {
        // First-party cookies only: Google Analytics (_ga, _ga_<id>, _gid, _gat…)
        // and Clarity (_clck, _clsk). Clarity's own-domain cookies are not ours to clear.
        if (!/^(_ga$|_ga_|_gid$|_gat|_clck$|_clsk$)/.test(name)) continue
        for (const domain of ['', `; domain=${host}`, `; domain=.${bare}`]) {
            document.cookie = `${name}=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/${domain}`
        }
    }
}

/** Load the analytics scripts, but only when the visitor has said yes. */
export function applyAnalytics(seo: ChurchSeo | undefined | null) {
    if (typeof window === 'undefined' || state.stored?.analytics !== true) return
    const ids = analyticsIds(seo)

    if (ids.ga && !loaded.ga) {
        loaded.ga = true
        const s = document.createElement('script')
        s.async = true
        s.src = `https://www.googletagmanager.com/gtag/js?id=${encodeURIComponent(ids.ga)}`
        document.head.appendChild(s)
        const w = window as any
        w.dataLayer = w.dataLayer || []
        w.gtag = function () { w.dataLayer.push(arguments) }
        w.gtag('js', new Date())
        w.gtag('config', ids.ga)
    }

    if (ids.clarity && !loaded.clarity) {
        loaded.clarity = true
        const w = window as any
        w.clarity = w.clarity || function (...args: unknown[]) { (w.clarity.q = w.clarity.q || []).push(args) }
        const s = document.createElement('script')
        s.async = true
        s.src = `https://www.clarity.ms/tag/${encodeURIComponent(ids.clarity)}`
        document.head.appendChild(s)
    }
}

export function useConsent() {
    const choice = computed<ConsentChoice>(() => ({
        analytics: state.stored?.analytics ?? null,
        media:     state.stored?.media ?? false,
    }))

    function save(next: ConsentChoice) {
        const withdrew = state.stored?.analytics === true && next.analytics !== true
        const record: StoredConsent = { ...next, v: VERSION, at: new Date().toISOString() }
        state.stored = record
        try {
            window.localStorage.setItem(STORAGE_KEY, JSON.stringify(record))
        } catch {
            // Private browsing can refuse storage; the choice then lasts this visit.
        }
        state.settingsOpen = false

        // A loaded analytics script cannot be unloaded. Clear its cookies and
        // reload, so it stops at once instead of on the next visit.
        if (withdrew && (loaded.ga || loaded.clarity)) {
            clearAnalyticsCookies()
            window.location.reload()
        } else if (withdrew) {
            clearAnalyticsCookies()
        }
    }

    /** Remember "always play external videos", keeping the analytics answer. */
    function allowMedia() {
        save({ analytics: choice.value.analytics, media: true })
    }

    return {
        choice,
        settingsOpen: computed(() => state.settingsOpen),
        openSettings:  () => { state.settingsOpen = true },
        closeSettings: () => { state.settingsOpen = false },
        save,
        allowMedia,
    }
}
