/**
 * The sermon's own name, from a YouTube livestream title.
 *
 * Titles synced from YouTube carry the whole livestream label, e.g.
 * "SELA HAMMAHLEKOTH || SUNDAY SERVICE || THE COP AMSTERDAM CENTRAL || 16 AUGUST 2026".
 * Cards and banners show the part before the first separator; the date and
 * speaker are shown separately anyway. A title without separators keeps its
 * words as typed.
 *
 * Titles typed in capitals throughout are shown in normal capitalisation
 * ("Sela Hammahlekoth"), because a wall of capitals reads as shouting in a
 * card or banner. Titles with any lower-case letters are left exactly as the
 * church wrote them.
 */
export function sermonHeadline(title: string): string {
    // Separators: "||", "|", or an en/em dash with a space on at least one side
    // ("YOU! —Evangelist …" as YouTube titles are often typed). A plain hyphen
    // is never a separator, so names like "Ga-Adangbe" stay whole.
    const first = title
        .split(/\s*(?:\|\||\||\s[–—]|[–—]\s)\s*/)
        .find(s => s.trim().length > 0)
        ?.trim()

    const headline = first && first.length >= 3 ? first : title
    return normaliseCaps(headline)
}

/**
 * Text typed in capitals throughout ("WOMEN's MINISTRY") in normal
 * capitalisation ("Women's Ministry"); anything else exactly as written.
 * Used for sermon titles and ministry names, which arrive as people typed them.
 */
export function normaliseCaps(text: string): string {
    return isAllCaps(text) ? toTitleCase(text) : text
}

/** Abbreviations that stay in capitals. */
const KEEP_UPPER = new Set(['COP', 'PIWC', 'USA', 'UK', 'NL', 'II', 'III', 'IV', 'TV'])
/** Short joining words kept lower-case unless they open the title. */
const MINOR = new Set(['a', 'an', 'and', 'as', 'at', 'by', 'for', 'in', 'of', 'on', 'or', 'the', 'to', 'with'])

/**
 * Typed in capitals, allowing a stray lower-case letter: YouTube titles like
 * "NATIONAL YOUTH WEEK 2026 ClIMAX SERVICE" (an l for an I) or
 * "WOMEN's MINISTRY" are still shouting.
 */
function isAllCaps(text: string): boolean {
    const letters = text.replace(/[^\p{L}]/gu, '')
    if (letters.length < 4) return false
    const upper = letters.replace(/[^\p{Lu}]/gu, '').length
    return upper / letters.length >= 0.85
}

function toTitleCase(text: string): string {
    let first = true
    return text.replace(/[\p{L}\p{N}'’]+/gu, (word, offset: number) => {
        // A new clause after a dash or colon starts with a capital too.
        const isFirst = first || /[-:–—]\s*$/.test(text.slice(0, offset))
        first = false
        if (KEEP_UPPER.has(word)) return word
        if (/^\d+(st|nd|rd|th)$/i.test(word)) return word.toLowerCase() // 1ST -> 1st
        if (/\p{N}/u.test(word)) return word // 2026 and other codes stay as typed
        const lower = word.toLocaleLowerCase()
        if (!isFirst && MINOR.has(lower)) return lower
        return lower.charAt(0).toLocaleUpperCase() + lower.slice(1)
    })
}
