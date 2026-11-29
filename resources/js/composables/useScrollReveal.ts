import { onBeforeUnmount, onMounted } from 'vue'

/**
 * Fades `.reveal` elements up as they scroll into view.
 *
 * Content is visible by default. Only once this script is running, and able to
 * bring things back, does it put `reveal-on` on <html>, which is what hides the
 * not-yet-seen elements (see app.css). So if the script fails, the browser lacks
 * IntersectionObserver, or the visitor has asked for reduced motion, the page
 * simply shows everything instead of leaving sections blank.
 *
 * Elements that appear after the page loads (a filtered list, a panel opened
 * later) are picked up too, rather than staying hidden forever.
 */
export function useScrollReveal() {
    let io: IntersectionObserver | null = null
    let mo: MutationObserver | null = null

    onMounted(() => {
        const reduced = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches
        // Automated browsers (screenshot, preview and testing tools) capture the
        // page without scrolling, so they get it as-is rather than half blank.
        const automated = navigator.webdriver === true
        if (reduced || automated || !('IntersectionObserver' in window)) {
            document.documentElement.classList.remove('reveal-on')
            return
        }

        io = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('reveal-visible')
                        io?.unobserve(entry.target)
                    }
                })
            },
            { threshold: 0.1, rootMargin: '0px 0px -48px 0px' },
        )

        // Anything already on screen is shown at once rather than waiting for the
        // observer's first callback, which a slow phone or busy main thread can
        // delay by seconds — long enough to leave the hero headline invisible.
        const onScreen = (el: Element) => {
            const r = el.getBoundingClientRect()
            return r.top < window.innerHeight && r.bottom > 0
        }

        const watch = (root: ParentNode) => {
            root.querySelectorAll('.reveal:not(.reveal-visible)').forEach((el) => {
                if (onScreen(el)) el.classList.add('reveal-visible')
                else io?.observe(el)
            })
        }

        watch(document)

        mo = new MutationObserver((records) => {
            records.forEach((r) => r.addedNodes.forEach((node) => {
                if (!(node instanceof Element)) return
                if (node.matches('.reveal:not(.reveal-visible)')) {
                    if (onScreen(node)) node.classList.add('reveal-visible')
                    else io?.observe(node)
                }
                watch(node)
            }))
        })
        mo.observe(document.body, { childList: true, subtree: true })

        // Set last, in the same task as the first render, so nothing flashes.
        document.documentElement.classList.add('reveal-on')
    })

    onBeforeUnmount(() => {
        io?.disconnect()
        mo?.disconnect()
    })
}
