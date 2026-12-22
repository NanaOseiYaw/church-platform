<script setup lang="ts">
/**
 * Youth Ministry — a bespoke public page for the Church of Pentecost SaaS platform.
 *
 * Stays inside the platform shell: same navbar, footer, layout, font and
 * Church of Pentecost palette. Energy comes from clean typography, generous
 * spacing and real information — not from motion, effects or off-brand colour.
 *
 * Palette (locked): Dark Blue #1E5AA8 (brand-600) = primary + headings,
 * Light Blue #5AA9E6 (brand-400) = accents, White = main background. Red is kept
 * for things that are live right now, so it isn't used here.
 *
 * Only real content: no invented statistics, quotes or placeholder events.
 * (Those were removed on 2026-11-27; add real ones back only with real data,
 * and quotes only with the person's permission.)
 *
 * The meeting day, time and place come from Settings → Services ("Youth meeting").
 * Never type them into this file: it once told visitors the wrong day.
 */
import { ref, computed, onMounted, onBeforeUnmount } from 'vue'
import { Link } from '@inertiajs/vue3'
import PublicLayout from '@/Layouts/PublicLayout.vue'
import EventCard from '@/Components/Cards/EventCard.vue'
import { useChurch } from '@/composables/useChurch'
import InstagramGallery from '@/Components/Public/InstagramGallery.vue'
import type { InstagramPost } from '@/types'
import { ArrowRight } from 'lucide-vue-next'

type PublicEvent = {
    id: number
    title: string
    date?: string
    time?: string
    location?: string | null
    category?: string | null
    image?: string | null
    start_at?: string | null
}

type Meeting = { day: string; time: string; location: string | null }

const props = defineProps<{
    ages?: string | null
    /** The answers in the youth call and answer; "Youth!" is called before each. */
    slogan?: string[]
    meetings?: Meeting[]
    events?: PublicEvent[]
    nextEvent?: { title: string; starts_at: string } | null
    /** The whole church's Instagram, not a youth account: never label it as youth. */
    instagramPosts?: InstagramPost[]
}>()

const { church, contact } = useChurch()

// The town after the Dutch postcode in the church's address; left out if there is none.
const city = computed(() => contact.value.address?.match(/\d{4}\s?[A-Z]{2},?\s+([^,\d]+)/)?.[1].trim() ?? null)

/* ── Events — the real upcoming feed only ───────────────────────────────────── */
// No invented placeholder events: with nothing scheduled the section is left out,
// because the hero already says when we meet.
const eventList = computed<PublicEvent[]>(() => props.events ?? [])

/* ── Regular meeting — from Settings, nothing shown until it is filled in ───── */
const meetingList = computed<Meeting[]>(() => props.meetings ?? [])
const meetingWhen = (m: Meeting) => `${m.day}s at ${m.time}`
// Every meeting in one place: the place gets its own line. More than one place:
// each is named beside its own time, so they can't be mixed up.
const places = computed(() => [...new Set(meetingList.value.map(m => m.location).filter(Boolean))])
const whenLines = computed(() => meetingList.value.map(m =>
    places.value.length > 1 && m.location ? `${meetingWhen(m)}, ${m.location}` : meetingWhen(m)))
const place = computed(() => places.value.length === 1 ? places.value[0] : null)

/* ── Actions — both open the contact form with the subject filled in ────────── */
const contactHref = (subject: string) => `/contact?subject=${encodeURIComponent(subject)}`
const askHref = contactHref('A question about the Youth Ministry')
// Nobody can say they are coming before they know when we meet.
const hasDate = computed(() => meetingList.value.length > 0 || eventList.value.length > 0)
const visitAction = computed(() => hasDate.value
    ? { label: "Let us know you're coming", href: contactHref('Visiting the Youth Ministry for the first time') }
    : { label: 'Ask when we meet', href: contactHref('When does the Youth Ministry meet?') })
// Names the day only once it is filled in.
const closingTitle = computed(() => meetingList.value.length
    ? `Come on ${[...new Set(meetingList.value.map(m => m.day))].join(' or ')}`
    : 'Come and meet us')
const meetingSentence = computed(() => meetingList.value.length
    ? `We meet on ${meetingList.value.map(meetingWhen).join(' and ')}.`
    : '')

// Directions only when a place is filled in. A full address (it has a comma) is
// used as it is; anything else is a room, so the map opens the church's address.
const directionsUrl = (m: Meeting) => {
    if (!m.location) return null
    return m.location.includes(',')
        ? `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(m.location)}`
        : contact.value.mapsUrl
}
const directions = computed(() => place.value
    ? directionsUrl(meetingList.value.find(m => m.location)!)
    : null)

// One event sits beside the countdown; more events share the row evenly.
const eventGrid = computed(() => ({
    1: 'lg:grid-cols-3',
    2: 'sm:grid-cols-2',
    3: 'sm:grid-cols-2 lg:grid-cols-3',
}[eventList.value.length] ?? 'sm:grid-cols-2 lg:grid-cols-4'))

/* ── Live countdown — only to a real, dated gathering ──────────────────────── */
// The server sends the soonest youth event with its start in church time, so the
// clock is right wherever the visitor is. It goes away once the event has started.
const startsAt = props.nextEvent ? new Date(props.nextEvent.starts_at).getTime() : NaN
const nowTs = ref(Date.now())
const counting = computed(() => startsAt > nowTs.value)
let clockTimer: number | undefined
const countdown = computed(() => {
    const s = Math.floor(Math.max(0, startsAt - nowTs.value) / 1000)
    return {
        days:    Math.floor(s / 86400),
        hours:   Math.floor((s % 86400) / 3600),
        minutes: Math.floor((s % 3600) / 60),
    }
})
const pad = (n: number) => String(n).padStart(2, '0')

/* ── About / mission pillars ───────────────────────────────────────────────── */
const pillars = [
    { title: 'Worship', body: 'We sing and pray with our whole heart, and put Jesus first.' },
    { title: 'Discipleship', body: 'We read the Bible together and talk honestly about what it means for our lives.' },
    { title: 'Belonging', body: 'People know your name here, and notice when you are not there.' },
    { title: 'Mission', body: 'We serve our city and carry the hope of Jesus to the nations.' },
]

onMounted(() => {
    if (counting.value) {
        clockTimer = window.setInterval(() => {
            nowTs.value = Date.now()
            if (!counting.value) clearInterval(clockTimer)
        }, 30_000)
    }
})
onBeforeUnmount(() => {
    if (clockTimer) clearInterval(clockTimer)
})
</script>

<template>
    <PublicLayout
        title="Youth Ministry"
        :description="`Youth Ministry at ${church.name}, for young people and students${ages ? ` aged ${ages}` : ''}. ${meetingSentence} Everyone is welcome.`.replace(/\s+/g, ' ')"
    >
        <!-- ══════════════════ 1 · HERO ══════════════════ -->
        <section class="on-dark gradient-dark-mesh relative overflow-hidden">
            <div class="relative z-10 mx-auto grid max-w-7xl content-center gap-x-12 gap-y-9 px-6 py-14 sm:py-20 md:min-h-[calc(100svh-4rem)] lg:grid-cols-12 lg:px-8">
                <div class="lg:col-span-8">
                    <p class="mb-7 text-xs font-semibold tracking-[0.2em] uppercase text-brand-300">
                        {{ church.name }}
                    </p>

                    <h1 class="font-display text-white leading-[1.05] tracking-tight
                               text-[2.85rem] sm:text-6xl lg:text-7xl xl:text-[5.5rem]">
                        Youth Ministry
                        <span v-if="city" class="block gradient-text-light">{{ city }}</span>
                    </h1>

                    <p v-if="slogan?.length" class="mt-6 text-lg sm:text-2xl font-bold leading-snug text-white">
                        <span v-for="(line, i) in slogan" :key="line" class="block" :style="{ '--line': i }">
                            <span class="chant-call text-brand-300">Youth!</span>
                            {{ ' ' }}<span class="chant-answer">{{ line }}</span>
                        </span>
                    </p>

                    <p class="mt-4 text-lg sm:text-xl text-white/75 leading-relaxed max-w-2xl">
                        We are the young people and students of {{ church.name }}.
                        Come and worship, read the Bible and make friends with us. You don't
                        need to know anyone before you come.
                    </p>
                </div>

                <!-- When, where, who: before the buttons on a phone, beside the headline on a desktop. -->
                <dl class="divide-y divide-white/15 border-y border-white/15 text-white self-end
                           lg:col-span-4 lg:col-start-9 lg:row-span-2 lg:row-start-1">
                    <div v-if="whenLines.length" class="grid grid-cols-[3.5rem_1fr] items-baseline gap-x-2 py-3.5 lg:block lg:py-5">
                        <dt class="text-sm font-medium text-brand-300">When</dt>
                        <dd v-for="line in whenLines" :key="line" class="col-start-2 text-lg font-semibold leading-snug break-words lg:mt-1 lg:text-2xl">{{ line }}</dd>
                    </div>
                    <div v-if="place" class="grid grid-cols-[3.5rem_1fr] items-baseline gap-x-2 py-3.5 lg:block lg:py-5">
                        <dt class="text-sm font-medium text-brand-300">Where</dt>
                        <dd class="flex min-w-0 flex-wrap items-baseline gap-x-4 text-lg font-semibold leading-snug lg:mt-1 lg:block lg:text-2xl">
                            <span class="min-w-0 break-words">{{ place }}</span>
                            <a v-if="directions" :href="directions" target="_blank" rel="noopener noreferrer"
                               class="-my-3 inline-flex min-h-11 items-center rounded-sm text-base font-semibold text-white underline decoration-white/50 underline-offset-4 hover:decoration-white lg:my-0 lg:flex lg:w-fit">
                                Get directions<span class="sr-only"> (opens in a map)</span>
                            </a>
                        </dd>
                    </div>
                    <div class="grid grid-cols-[3.5rem_1fr] items-baseline gap-x-2 py-3.5 lg:block lg:py-5">
                        <dt class="text-sm font-medium text-brand-300">Who</dt>
                        <dd class="text-lg font-semibold leading-snug lg:mt-1 lg:text-2xl">
                            <template v-if="ages">Ages {{ ages }}, everyone</template><template v-else>Everyone</template> welcome
                        </dd>
                    </div>
                </dl>

                <div class="flex flex-col gap-3.5 sm:flex-row sm:items-center lg:col-span-8">
                    <Link :href="visitAction.href"
                          class="inline-flex items-center justify-center gap-2 rounded-lg bg-white text-brand-700 font-semibold px-7 py-3.5 text-base
                                 hover:bg-brand-50 active:bg-brand-100 transition-colors duration-200 shadow-sm">
                        {{ visitAction.label }}
                        <ArrowRight class="w-4 h-4" aria-hidden="true" />
                    </Link>
                    <a v-if="eventList.length" href="#events"
                       class="inline-flex items-center justify-center gap-2 rounded-lg border border-white/50 text-white font-semibold px-7 py-3.5 text-base
                              hover:bg-white/10 hover:border-white active:bg-white/20 transition-colors duration-200">
                        See upcoming events
                    </a>
                </div>
            </div>
        </section>

        <!-- ══════════════════ 2 · ABOUT / MISSION ══════════════════ -->
        <section id="about" class="bg-white">
            <div class="mx-auto max-w-7xl px-6 lg:px-8 py-20 md:py-28">
                <div class="grid lg:grid-cols-12 gap-12 lg:gap-16 items-start">
                    <div class="lg:col-span-5">
                        <div class="flex items-center gap-3 mb-6">
                            <span class="text-xs font-semibold tracking-[0.2em] uppercase text-brand-600">Our mission</span>
                        </div>
                        <h2 class="font-display text-4xl sm:text-5xl text-neutral-900 leading-[1.05]">
                            What we do together
                        </h2>
                        <p class="mt-7 text-lg text-neutral-600 leading-relaxed max-w-md">
                            We help young people meet God, find good friends, discover their
                            gifts and bring hope to their school, campus and city.
                        </p>
                        <div class="mt-6">
                            <Link href="/about"
                                  class="inline-flex min-h-11 items-center gap-2 text-brand-600 font-semibold hover:text-brand-700 transition-colors">
                                More about {{ church.name }}
                                <ArrowRight class="w-4 h-4" aria-hidden="true" />
                            </Link>
                        </div>
                    </div>

                    <ul class="lg:col-span-7 grid sm:grid-cols-2 gap-x-10 lg:pt-10">
                        <li v-for="p in pillars" :key="p.title" class="border-t border-neutral-200 py-6">
                            <h3 class="font-semibold text-lg text-neutral-900">{{ p.title }}</h3>
                            <p class="mt-1.5 text-base text-neutral-600 leading-relaxed">{{ p.body }}</p>
                        </li>
                    </ul>
                </div>
            </div>
        </section>

        <!-- ══════════════════ 3 · EVENTS (+ countdown) ══════════════════ -->
        <section v-if="eventList.length" id="events" class="scroll-mt-24 bg-white">
            <div class="mx-auto max-w-7xl px-6 lg:px-8 pb-20 md:pb-28">
                <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-6 mb-10">
                    <div>
                        <div class="flex items-center gap-3 mb-5">
                            <span class="text-xs font-semibold tracking-[0.2em] uppercase text-brand-600">What's on</span>
                        </div>
                        <h2 class="font-display text-4xl sm:text-5xl text-neutral-900 leading-tight">Come and be part of it.</h2>
                    </div>
                    <Link href="/events" class="inline-flex min-h-11 items-center gap-2 text-brand-600 font-semibold hover:text-brand-700 transition-colors shrink-0">
                        See all church events <ArrowRight class="w-4 h-4" aria-hidden="true" />
                    </Link>
                </div>

                <div class="grid grid-cols-1 gap-5" :class="eventGrid">
                    <!-- Countdown — only while a real youth event is still to come -->
                    <div v-if="nextEvent && counting" class="rounded-2xl bg-brand-600 overflow-hidden"
                         :class="eventList.length === 1 ? 'lg:col-span-2' : 'col-span-full'">
                        <div class="flex h-full flex-col justify-between gap-6 px-6 py-6 sm:px-8"
                             :class="eventList.length === 1 ? 'lg:py-8' : 'sm:flex-row sm:items-center'">
                            <div class="min-w-0">
                                <p class="mb-2 text-xs font-semibold tracking-[0.2em] uppercase text-white/85">Next youth event</p>
                                <p class="font-display text-2xl text-white leading-tight break-words">{{ nextEvent.title }}</p>
                            </div>
                            <div class="flex shrink-0 items-center gap-7" role="timer"
                                 :aria-label="`Starts in ${countdown.days} days, ${countdown.hours} hours and ${countdown.minutes} minutes`">
                                <div v-for="unit in [
                                        { v: countdown.days, l: 'Days' },
                                        { v: countdown.hours, l: 'Hours' },
                                        { v: countdown.minutes, l: 'Min' },
                                    ]" :key="unit.l" aria-hidden="true">
                                    <div class="font-display text-3xl sm:text-4xl text-white tabular-nums leading-none">{{ pad(unit.v) }}</div>
                                    <div class="mt-1.5 text-xs font-medium text-white/85">{{ unit.l }}</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Event cards (reuses the shared EventCard component) -->
                    <div v-for="ev in eventList" :key="ev.id"
                        >
                        <EventCard :event="(ev as any)" />
                    </div>
                </div>
            </div>
        </section>

        <!--
            ══════════════════ 4 · INSTAGRAM ══════════════════
            Real posts from the church's account, or nothing at all: the section is
            absent until Instagram is connected.
        -->
        <section v-if="instagramPosts?.length" id="instagram" class="bg-white">
            <div class="mx-auto max-w-7xl px-6 lg:px-8 pb-20 md:pb-28">
                <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-6 mb-10">
                    <div>
                        <p class="mb-5 text-xs font-semibold tracking-[0.2em] uppercase text-brand-600">Instagram</p>
                        <h2 class="font-display text-4xl sm:text-5xl text-neutral-900 leading-tight">Around our church.</h2>
                    </div>
                    <a v-if="church.socials?.instagram" :href="church.socials.instagram" target="_blank" rel="noopener noreferrer"
                       class="inline-flex min-h-11 items-center gap-2 text-brand-600 font-semibold hover:text-brand-700 transition-colors shrink-0">
                        Follow on Instagram <ArrowRight class="w-4 h-4" aria-hidden="true" />
                        <span class="sr-only">(opens in a new tab)</span>
                    </a>
                </div>
                <InstagramGallery :posts="instagramPosts" variant="strip" :limit="6" />
            </div>
        </section>

        <!-- ══════════════════ 5 · CALL TO ACTION ══════════════════ -->
        <section class="bg-white">
            <div class="mx-auto max-w-7xl px-6 lg:px-8 pb-20 md:pb-28">
                <div class="on-dark rounded-2xl bg-brand-600 px-6 sm:px-14 py-16 md:py-20 text-center">
                    <div class="max-w-2xl mx-auto">
                        <h2 class="font-display text-4xl sm:text-5xl lg:text-6xl text-white leading-[1.05] mb-5">
                            {{ closingTitle }}
                        </h2>
                        <p class="text-white/85 text-lg leading-relaxed mb-9 max-w-lg mx-auto">
                            {{ meetingSentence }} Come as you are, and bring a friend if you like.
                        </p>
                        <div class="flex flex-col justify-center gap-3.5 sm:flex-row">
                            <Link :href="visitAction.href"
                                  class="inline-flex items-center justify-center gap-2 rounded-lg bg-white text-brand-700 font-semibold px-5 sm:px-8 py-4 text-base
                                         hover:bg-brand-50 active:bg-brand-100 shadow-sm transition-colors duration-200">
                                {{ visitAction.label }}
                                <ArrowRight class="w-4 h-4" aria-hidden="true" />
                            </Link>
                            <a v-if="directions" :href="directions" target="_blank" rel="noopener noreferrer"
                               class="inline-flex items-center justify-center rounded-lg border border-white/60 px-5 sm:px-8 py-4 text-base font-semibold text-white transition-colors duration-200 hover:border-white hover:bg-white/10 active:bg-white/20">
                                Get directions<span class="sr-only"> (opens in a map)</span>
                            </a>
                        </div>
                        <!-- For someone who isn't ready to say they are coming. -->
                        <Link v-if="hasDate" :href="askHref"
                              class="mt-4 inline-flex min-h-11 items-center rounded-sm font-semibold text-white underline decoration-white/60 underline-offset-4 hover:decoration-white">
                            Ask us a question first
                        </Link>
                    </div>
                </div>
            </div>
        </section>
    </PublicLayout>
</template>

<style scoped>
/* The site's focus outline is dark blue, which disappears on these dark surfaces. */
.on-dark :focus-visible {
    outline-color: #fff;
    outline-offset: 3px;
    border-radius: revert-layer; /* keep the button's own corners */
}

/* The slogan arrives in its own rhythm, once: "Youth!", then the answer, line by
   line. The resting state is plain visible text, so nothing depends on the motion. */
.chant-call, .chant-answer {
    display: inline-block;
    animation: chant 300ms cubic-bezier(0.23, 1, 0.32, 1) backwards;
    animation-delay: calc(150ms + var(--line) * 260ms);
}
.chant-answer { animation-delay: calc(270ms + var(--line) * 260ms); }
@keyframes chant {
    from { opacity: 0; transform: translateY(8px); }
}
@keyframes chant-fade {
    from { opacity: 0; }
}
/* Same rhythm, no movement. */
@media (prefers-reduced-motion: reduce) {
    .chant-call, .chant-answer { animation-name: chant-fade; }
}
</style>
