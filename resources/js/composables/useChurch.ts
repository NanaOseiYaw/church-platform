import { computed } from 'vue'
import { usePage } from '@inertiajs/vue3'
import type { ChurchBranding } from '@/types'

/**
 * Seeded or half-filled settings ("TODO: Street address…", "+31 6 00 000 000")
 * must never reach visitors. A value counts as missing when it is empty or
 * still carries a placeholder marker.
 */
export function isPlaceholder(value: string | null | undefined): boolean {
    const v = (value ?? '').trim()
    if (!v) return true
    return /^(todo|tbd|tba|xxx)\b/i.test(v) || /00 000 000/.test(v)
}

export function useChurch() {
    const page = usePage()
    const church = computed<ChurchBranding>(() => page.props.church as ChurchBranding)

    /** Contact details safe to show publicly; placeholders come back as null. */
    const contact = computed(() => {
        const c = church.value
        const address = isPlaceholder(c.address) ? null : c.address.trim()
        const phone   = isPlaceholder(c.phone)   ? null : c.phone.trim()
        const email   = isPlaceholder(c.email)   ? null : c.email.trim()
        return {
            address,
            phone,
            email,
            // Opens the visitor's own maps app on phones, Google Maps on desktop.
            mapsUrl: address
                ? `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(address)}`
                : null,
        }
    })

    return { church, contact }
}
