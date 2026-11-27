import { computed, onBeforeUnmount, onMounted, ref, type Ref } from 'vue'
import type { ServiceTime } from '@/types'

/**
 * Turns the church's weekly service times into departure-board rows.
 *
 * Each service keeps a fixed line letter (A, B, C… in the order the church
 * lists them) and a live status: "Now" for two hours after a start, then
 * "Today", "Tomorrow" or "In N days". The clock ticks every 30 seconds, so a
 * status changes on the board as a visible event rather than on reload.
 *
 * Times are shown on the 24-hour clock, as on Dutch station boards. Status is
 * worked out in the visitor's own time zone, which for this church's visitors
 * is Amsterdam's.
 */

export interface BoardRow {
    line:   string
    day:    string
    times:  string[]   // 24h, e.g. ['10:00']
    status: string     // 'Now', 'Today', 'Tomorrow', 'In 3 days'
    isNow:  boolean
    next:   Date | null
}

const DAYS = ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday']
const LIVE_WINDOW_MS = 2 * 60 * 60 * 1000

/** "7:00 PM" / "19:00" / "10am" → [hours, minutes], or null when unreadable. */
function parseTime(raw: string): [number, number] | null {
    const m = raw.trim().toLowerCase().match(/^(\d{1,2})(?:[:.](\d{2}))?\s*(am|pm)?$/)
    if (!m) return null
    let h = parseInt(m[1], 10)
    const min = m[2] ? parseInt(m[2], 10) : 0
    if (m[3] === 'pm' && h < 12) h += 12
    if (m[3] === 'am' && h === 12) h = 0
    if (h > 23 || min > 59) return null
    return [h, min]
}

const pad = (n: number) => String(n).padStart(2, '0')

export function to24h(raw: string): string {
    const t = parseTime(raw)
    return t ? `${pad(t[0])}:${pad(t[1])}` : raw
}

/** The next start of this weekday + time from `now`, counting a service that started under two hours ago as current. */
function nextStart(dow: number, hm: [number, number], now: Date): Date {
    const d = new Date(now)
    d.setHours(hm[0], hm[1], 0, 0)
    let delta = (dow - now.getDay() + 7) % 7
    d.setDate(d.getDate() + delta)
    if (d.getTime() + LIVE_WINDOW_MS <= now.getTime()) d.setDate(d.getDate() + 7)
    return d
}

function statusFor(start: Date, now: Date): { label: string; isNow: boolean } {
    if (start.getTime() <= now.getTime()) return { label: 'Now', isNow: true }
    const day0 = new Date(now); day0.setHours(0, 0, 0, 0)
    const dayS = new Date(start); dayS.setHours(0, 0, 0, 0)
    const days = Math.round((dayS.getTime() - day0.getTime()) / 86_400_000)
    if (days === 0) return { label: 'Today', isNow: false }
    if (days === 1) return { label: 'Tomorrow', isNow: false }
    return { label: `In ${days} days`, isNow: false }
}

export function useServiceSchedule(serviceTimes: Ref<ServiceTime[]> | (() => ServiceTime[])) {
    const now = ref(new Date())
    let timer: number | undefined

    onMounted(() => { timer = window.setInterval(() => { now.value = new Date() }, 30_000) })
    onBeforeUnmount(() => { if (timer) clearInterval(timer) })

    const source = typeof serviceTimes === 'function' ? computed(serviceTimes) : serviceTimes

    const rows = computed<BoardRow[]>(() => (source.value ?? []).map((s, i) => {
        const dow   = DAYS.indexOf((s.day ?? '').trim().toLowerCase())
        const times = (s.times ?? []).map(to24h)
        let best: Date | null = null
        if (dow >= 0) {
            for (const raw of s.times ?? []) {
                const hm = parseTime(raw)
                if (!hm) continue
                const d = nextStart(dow, hm, now.value)
                if (!best || d < best) best = d
            }
        }
        const st = best ? statusFor(best, now.value) : { label: '', isNow: false }
        return {
            line:   String.fromCharCode(65 + (i % 26)),
            day:    s.day,
            times,
            status: st.label,
            isNow:  st.isNow,
            next:   best,
        }
    }))

    /** The first listed service: the one the big sign announces. */
    const main = computed<BoardRow | null>(() => rows.value[0] ?? null)
    const anyNow = computed(() => rows.value.some(r => r.isNow))

    return { rows, main, anyNow }
}
