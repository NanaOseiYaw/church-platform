/**
 * The sermon's own name, from a YouTube livestream title.
 *
 * Titles synced from YouTube carry the whole livestream label, e.g.
 * "SELA HAMMAHLEKOTH || SUNDAY SERVICE || THE COP AMSTERDAM CENTRAL || 16 AUGUST 2026".
 * Cards and banners show the part before the first separator; the date and
 * speaker are shown separately anyway. A title without separators is returned
 * as it is, so hand-typed titles are never altered.
 */
export function sermonHeadline(title: string): string {
    const first = title
        .split(/\s*(?:\|\||\||\s[–—]\s)\s*/)
        .find(s => s.trim().length > 0)
        ?.trim()

    return first && first.length >= 3 ? first : title
}
