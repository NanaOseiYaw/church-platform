/**
 * In-page links to a section ("Plan your visit" → #plan-your-visit).
 *
 * A plain `href="#id"` is not reliable here: Inertia treats the hash change as
 * a history navigation and restores the old scroll position, so the page
 * started scrolling and stopped about 100px down. Instead the click scrolls to
 * the section itself and writes the hash with replaceState (which fires no
 * popstate), keeping Inertia's history state intact.
 */
export function scrollToSection(id: string): boolean {
    const el = document.getElementById(id)
    if (!el) return false

    // Scroll the window to an explicit position (honouring the section's
    // scroll-margin for the sticky nav) rather than scrollIntoView, which was
    // seen doing nothing at desktop widths with the body's overflow-x clip.
    const reduce = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches
    const margin = parseFloat(getComputedStyle(el).scrollMarginTop) || 0
    const top = el.getBoundingClientRect().top + window.scrollY - margin
    window.scrollTo({ top: Math.max(0, top), behavior: reduce ? 'auto' : 'smooth' })
    history.replaceState(history.state, '', `#${id}`)

    // Keyboard and screen-reader users continue from the section they jumped to.
    if (!el.hasAttribute('tabindex')) el.setAttribute('tabindex', '-1')
    el.focus({ preventScroll: true })
    return true
}

/**
 * Click handler for a link to `#id`. Ordinary clicks scroll in place when the
 * section is on this page; modified clicks (new tab) and links from other
 * pages keep their normal behaviour.
 */
export function onSectionLinkClick(event: MouseEvent, id: string): void {
    if (event.defaultPrevented || event.button !== 0) return
    if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return
    if (scrollToSection(id)) event.preventDefault()
}
