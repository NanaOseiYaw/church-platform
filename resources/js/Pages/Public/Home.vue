<script setup lang="ts">
/**
 * Homepage — the "Departures" wayfinding world.
 *
 * The page is a station: a brand-blue sign announcing the next service at
 * sign scale, a departure board of every weekly service with a live status,
 * and the worship itself on the "platform screen" (the hero video or image).
 * Below, each section is a full-width band on one rhythm: plan your visit as
 * a route, events as a timetable, the latest sermon on a board, ministries as
 * lines, notices, Instagram, the livestream, and a closing sign.
 *
 * Colour is spent once: the sign blue, the board black and signal yellow
 * open the page; below it the bands are white and pale grey, with blue only
 * on sign tiles and line badges, and yellow only on the primary action.
 *
 * Everything shown is real: sections hide or say plainly when they are empty,
 * and every section respects its switch in Settings → Homepage.
 */
import { Link } from '@inertiajs/vue3'
import PublicLayout from '@/Layouts/PublicLayout.vue'
import InstagramGallery from '@/Components/Public/InstagramGallery.vue'
import LineBadge from '@/Components/Wayfinding/LineBadge.vue'
import SignHeading from '@/Components/Wayfinding/SignHeading.vue'
import ServiceBoard from '@/Components/Wayfinding/ServiceBoard.vue'
import { useChurch } from '@/composables/useChurch'
import { useServiceSchedule } from '@/composables/useServiceSchedule'
import { sermonHeadline } from '@/composables/useSermonTitle'
import type { Event, Sermon, Announcement, Stat, ServiceTime, Testimonial, MinistryHighlight, InstagramPost } from '@/types'
import {
    ArrowRight, ArrowDown, Play, Pause, CalendarDays, MapPin, Clock, MessageCircle,
    Users, Megaphone, Instagram, Radio, Mic2, Quote,
} from 'lucide-vue-next'
import { computed, ref, onMounted, nextTick } from 'vue'

const props = defineProps<{
    serviceTimes:        ServiceTime[]
    featuredEvents:      Event[]
    latestSermons:       Sermon[]
    announcements:       Announcement[]
    stats:               Stat[]
    testimonials:        Testimonial[]
    ministryHighlights:  MinistryHighlight[]
    heroDescription:     string | null
    heroImage:           string | null
    heroVideo:           string | null
    hasLivestream:       boolean
    eventsSubtitle:      string | null
    ministryHeading:     string | null
    ministryBody:        string | null
    sermonsSubtitle:     string | null
    testimonialsSubtitle: string | null
    livestreamCta:       string | null
    sectionVisibility: {
        events:        boolean
        ministry:      boolean
        sermons:       boolean
        testimonials:  boolean
        announcements: boolean
        livestream:    boolean
        instagram:     boolean
    }
    instagramPosts:      InstagramPost[]
}>()

const { church } = useChurch()

// ── The board ─────────────────────────────────────────────────────────────────
const { rows, main, anyNow } = useServiceSchedule(() => props.serviceTimes)
const streams = computed(() => props.hasLivestream && props.sectionVisibility.livestream)

const welcome = computed(() =>
    props.heroDescription ?? church.value.description ?? 'Everyone is welcome. Come as you are.'
)

// Directions open in the visitor's own maps app; only when an address is set.
const mapsUrl = computed(() => church.value.address
    ? `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(church.value.address)}`
    : null)

// ── The platform screen: hero video ──────────────────────────────────────────
// The image (or the deep sign colour) paints first; the video is only created
// after mount, and never for visitors who asked for reduced motion or data.
const heroVideoEl  = ref<HTMLVideoElement | null>(null)
const videoAllowed = ref(false)
const videoReady   = ref(false)
const videoPaused  = ref(false)

onMounted(async () => {
    if (!props.heroVideo) return
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches
    const saveData      = (navigator as any).connection?.saveData === true
    if (reducedMotion || saveData) return

    videoAllowed.value = true
    await nextTick()
    const el = heroVideoEl.value
    if (!el) return
    el.muted = true   // set again right before play(): some browsers ignore the attribute
    el.play().catch(() => { videoPaused.value = true })
})

// Moving content longer than five seconds needs a stop control (WCAG 2.2.2).
function toggleHeroVideo() {
    const el = heroVideoEl.value
    if (!el) return
    if (el.paused) { el.play().catch(() => {}); videoPaused.value = false }
    else           { el.pause();                videoPaused.value = true  }
}

const hasScreen = computed(() => !!props.heroImage || !!props.heroVideo)

// ── Lower sections ───────────────────────────────────────────────────────────
const latest    = computed(() => props.latestSermons[0] ?? null)
const moreSermons = computed(() => props.latestSermons.slice(1, 3))

/** "Sun, Dec 31, 2026" → { dow: 'Sun', day: '31', month: 'Dec' } for the timetable. */
function dateParts(e: Event) {
    const d = e.start_at ? new Date(e.start_at) : null
    if (!d || isNaN(d.getTime())) return { dow: '', day: '—', month: '' }
    return {
        dow:   d.toLocaleDateString('en-GB', { weekday: 'short' }),
        day:   String(d.getDate()),
        month: d.toLocaleDateString('en-GB', { month: 'short' }),
    }
}
const eventTime = (e: Event) => (e as any).time_range || (e as any).time || ''
</script>

<template>
    <PublicLayout
        title="Home"
        :description="`${church.name} — ${church.tagline}.`"
    >
        <!-- ══ 1 · Sign + departure board ═══════════════════════════════════ -->
        <section class="grid lg:grid-cols-12" aria-label="Services">
            <!-- The sign -->
            <div class="relative bg-brand-600 px-6 pb-12 pt-10 sm:px-10 lg:col-span-7 lg:px-14 lg:pb-16 lg:pt-14 xl:pl-[max(3.5rem,calc((100vw-80rem)/2+2rem))]">
                <div class="flex items-center gap-3">
                    <LineBadge :label="main?.line ?? 'A'" tone="sign" />
                    <span class="inline-flex h-10 w-10 items-center justify-center rounded-md bg-white text-brand-700" aria-hidden="true">
                        <ArrowRight class="h-6 w-6 -rotate-45" stroke-width="2.75" />
                    </span>
                    <p class="ml-1 text-base font-bold text-white/90 sm:text-lg">{{ church.name }}</p>
                </div>

                <h1 class="mt-10 font-display text-white leading-[0.9] lg:mt-14" style="font-size: clamp(3.5rem, 9vw, 7.5rem);">
                    <template v-if="main">
                        <span class="block">{{ main.day }}</span>
                        <span class="block tabular-nums text-signal">{{ main.times[0] }}</span>
                    </template>
                    <template v-else>{{ church.tagline || church.name }}</template>
                </h1>

                <!-- On a phone the board starts below the fold, so the action is repeated here. -->
                <a
                    href="#visit"
                    data-primary-action="sign"
                    class="mt-8 inline-flex items-center gap-2 rounded-md bg-signal px-6 py-3.5 text-lg font-bold text-board lg:hidden focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white"
                >
                    Plan your visit <ArrowDown class="h-5 w-5" aria-hidden="true" />
                </a>

                <p class="mt-8 max-w-xl text-lg leading-relaxed text-white/90 sm:text-xl">{{ welcome }}</p>

                <!-- Figures the church has entered in Settings → Homepage; nothing when none. -->
                <dl v-if="stats.length" class="mt-10 flex flex-wrap gap-x-10 gap-y-4 border-t-2 border-white/30 pt-6">
                    <div v-for="stat in stats" :key="stat.label">
                        <dt class="text-sm font-bold uppercase tracking-wider text-white/80">{{ stat.label }}</dt>
                        <dd class="font-display text-3xl tabular-nums text-white">{{ stat.value }}</dd>
                    </div>
                </dl>
            </div>

            <!-- The board -->
            <div class="lg:col-span-5">
                <ServiceBoard :rows="rows" :live="streams && anyNow">
                    <div class="flex flex-wrap gap-3">
                        <a
                            href="#visit"
                            data-primary-action="board"
                            class="inline-flex items-center gap-2 rounded-md bg-signal px-6 py-3.5 text-lg font-bold text-board transition-transform hover:-translate-y-0.5 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-signal"
                        >
                            Plan your visit <ArrowDown class="h-5 w-5" aria-hidden="true" />
                        </a>
                        <Link
                            v-if="streams"
                            href="/live"
                            class="inline-flex items-center gap-2 rounded-md border-2 border-white/30 px-5 py-3 text-lg font-bold text-white transition-colors hover:border-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white"
                        >
                            <Play class="h-4 w-4 fill-current" aria-hidden="true" /> Watch online
                        </Link>
                    </div>
                </ServiceBoard>
            </div>
        </section>

        <!-- ══ 2 · The platform screen: the worship itself ══════════════════ -->
        <section
            v-if="hasScreen"
            class="relative isolate flex h-[46vh] max-h-[560px] min-h-[280px] items-end overflow-hidden bg-brand-900"
            :style="props.heroImage ? { backgroundImage: `url(${props.heroImage})`, backgroundSize: 'cover', backgroundPosition: 'center' } : {}"
            aria-label="Worship"
        >
            <video
                v-if="videoAllowed && props.heroVideo"
                ref="heroVideoEl"
                :src="props.heroVideo"
                :poster="props.heroImage ?? undefined"
                class="absolute inset-0 -z-10 h-full w-full object-cover transition-opacity duration-700"
                :class="videoReady ? 'opacity-100' : 'opacity-0'"
                muted loop playsinline preload="auto"
                disablepictureinpicture disableremoteplayback
                aria-hidden="true" tabindex="-1"
                @canplay="videoReady = true"
                @error="videoAllowed = false"
            ></video>
            <div class="absolute inset-0 -z-10 bg-gradient-to-t from-black/75 via-black/10 to-transparent" aria-hidden="true"></div>

            <div class="mx-auto w-full max-w-7xl px-6 pb-8 pt-16 lg:px-8 lg:pb-10">
                <p class="font-display text-white text-4xl leading-none sm:text-6xl">{{ church.tagline || church.name }}</p>
            </div>

            <button
                v-if="videoAllowed && videoReady"
                type="button"
                class="absolute bottom-5 right-5 inline-flex h-11 w-11 items-center justify-center rounded-md bg-board/80 text-white hover:bg-board focus-visible:outline focus-visible:outline-2 focus-visible:outline-signal"
                :aria-label="videoPaused ? 'Play background video' : 'Pause background video'"
                @click="toggleHeroVideo"
            >
                <Play v-if="videoPaused" class="h-4 w-4 fill-current" aria-hidden="true" />
                <Pause v-else class="h-4 w-4 fill-current" aria-hidden="true" />
            </button>
        </section>

        <!-- ══ 3 · Plan your visit: the route ═════════════════════════════ -->
        <section id="visit" class="scroll-mt-24 bg-white">
            <div class="mx-auto max-w-7xl px-6 py-20 lg:px-8 md:py-28">
                <SignHeading :icon="MapPin" title="Plan your visit" />

                <ol class="relative grid gap-10 md:grid-cols-3 md:gap-8">
                    <!-- The route line connecting the stops -->
                    <div class="absolute left-[1.15rem] top-2 bottom-2 w-1.5 rounded-full bg-brand-600 md:left-2 md:right-2 md:top-[1.15rem] md:bottom-auto md:h-1.5 md:w-auto" aria-hidden="true"></div>

                    <li class="relative pl-14 md:pl-0 md:pt-14">
                        <span class="absolute left-0 top-0 inline-flex h-10 w-10 items-center justify-center rounded-full border-[5px] border-brand-600 bg-white" aria-hidden="true"></span>
                        <h3 class="font-display text-2xl text-neutral-900">Find us</h3>
                        <p v-if="church.address" class="mt-3 text-lg leading-relaxed text-neutral-700">{{ church.address }}</p>
                        <p v-else class="mt-3 text-lg leading-relaxed text-neutral-700">Our address is on the contact page.</p>
                        <a v-if="mapsUrl" :href="mapsUrl" target="_blank" rel="noopener noreferrer"
                           class="mt-4 inline-flex items-center gap-2 font-bold text-brand-700 underline-offset-4 hover:underline">
                            Open in maps <ArrowRight class="h-4 w-4" aria-hidden="true" />
                        </a>
                        <Link v-else href="/contact" class="mt-4 inline-flex items-center gap-2 font-bold text-brand-700 underline-offset-4 hover:underline">
                            Contact page <ArrowRight class="h-4 w-4" aria-hidden="true" />
                        </Link>
                    </li>

                    <li class="relative pl-14 md:pl-0 md:pt-14">
                        <span class="absolute left-0 top-0 inline-flex h-10 w-10 items-center justify-center rounded-full border-[5px] border-brand-600 bg-white" aria-hidden="true"></span>
                        <h3 class="font-display text-2xl text-neutral-900">Come at</h3>
                        <ul v-if="rows.length" class="mt-3 space-y-2">
                            <li v-for="row in rows" :key="row.line" class="flex items-center gap-3 text-lg text-neutral-700">
                                <LineBadge :label="row.line" tone="light" size="sm" />
                                <span class="font-semibold text-neutral-900">{{ row.day }}</span>
                                <span class="tabular-nums">{{ row.times.join(' · ') }}</span>
                            </li>
                        </ul>
                        <p v-else class="mt-3 text-lg text-neutral-700">Service times will be posted soon.</p>
                    </li>

                    <li class="relative pl-14 md:pl-0 md:pt-14">
                        <span class="absolute left-0 top-0 inline-flex h-10 w-10 items-center justify-center rounded-full bg-brand-600" aria-hidden="true"></span>
                        <h3 class="font-display text-2xl text-neutral-900">First time?</h3>
                        <p class="mt-3 text-lg leading-relaxed text-neutral-700">Questions before you come? Ask us anything — we'd love to hear from you.</p>
                        <Link href="/contact" class="mt-4 inline-flex items-center gap-2 font-bold text-brand-700 underline-offset-4 hover:underline">
                            <MessageCircle class="h-4 w-4" aria-hidden="true" /> Get in touch
                        </Link>
                    </li>
                </ol>
            </div>
        </section>

        <!-- ══ 4 · What's on: the timetable ═══════════════════════════════ -->
        <section v-if="sectionVisibility.events" class="border-t border-neutral-200 bg-neutral-50">
            <div class="mx-auto max-w-7xl px-6 py-20 lg:px-8 md:py-28">
                <SignHeading :icon="CalendarDays" title="What's on" href="/events" link-label="All events" />
                <p v-if="eventsSubtitle" class="-mt-6 mb-10 max-w-2xl text-lg text-neutral-600">{{ eventsSubtitle }}</p>

                <ul v-if="featuredEvents.length" class="divide-y divide-neutral-200 border-y-2 border-neutral-900">
                    <li v-for="event in featuredEvents" :key="event.id">
                        <Link
                            :href="`/events/${event.id}`"
                            class="group grid grid-cols-[4.5rem_1fr_auto] items-center gap-x-5 py-5 transition-colors hover:bg-white sm:grid-cols-[6rem_1fr_auto] sm:gap-x-8 sm:py-6 focus-visible:outline focus-visible:outline-2 focus-visible:outline-brand-600"
                        >
                            <span class="flex flex-col items-center rounded-md bg-brand-600 py-2 text-white">
                                <span class="text-xs font-bold uppercase tracking-wider">{{ dateParts(event).dow }}</span>
                                <span class="text-3xl font-bold leading-none tabular-nums">{{ dateParts(event).day }}</span>
                                <span class="text-xs font-bold uppercase tracking-wider">{{ dateParts(event).month }}</span>
                            </span>
                            <span class="min-w-0">
                                <span class="block font-display text-xl text-neutral-900 group-hover:text-brand-700 sm:text-2xl">{{ event.title }}</span>
                                <span class="mt-1 flex flex-wrap gap-x-4 gap-y-1 text-base text-neutral-600">
                                    <span v-if="eventTime(event)" class="inline-flex items-center gap-1.5"><Clock class="h-4 w-4" aria-hidden="true" />{{ eventTime(event) }}</span>
                                    <span v-if="event.location" class="inline-flex items-center gap-1.5"><MapPin class="h-4 w-4" aria-hidden="true" />{{ event.location }}</span>
                                </span>
                            </span>
                            <ArrowRight class="h-6 w-6 text-brand-700 transition-transform group-hover:translate-x-1" aria-hidden="true" />
                        </Link>
                    </li>
                </ul>
                <p v-else class="border-y-2 border-neutral-900 py-8 text-lg text-neutral-700">
                    Nothing is on the calendar right now. Our weekly services run as usual —
                    <Link href="/events" class="font-bold text-brand-700 underline underline-offset-4">see the full calendar</Link>.
                </p>
            </div>
        </section>

        <!-- ══ 5 · Latest message: on the board ═══════════════════════════ -->
        <section v-if="latest && sectionVisibility.sermons" class="border-t border-neutral-200 bg-white">
            <div class="mx-auto max-w-7xl px-6 py-20 lg:px-8 md:py-28">
                <SignHeading :icon="Mic2" title="Latest message" href="/sermons" link-label="All sermons" />

                <div class="grid gap-10 lg:grid-cols-12 lg:gap-12">
                    <Link
                        :href="`/sermons/${latest.slug ?? latest.id}`"
                        class="group lg:col-span-7 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-brand-600"
                    >
                        <span class="relative block aspect-video overflow-hidden rounded-md bg-brand-900">
                            <img v-if="latest.thumbnail" :src="latest.thumbnail" alt="" loading="lazy" decoding="async"
                                 class="h-full w-full object-cover transition-transform duration-700 group-hover:scale-[1.03]" />
                            <span class="absolute inset-0 flex items-center justify-center" aria-hidden="true">
                                <span class="inline-flex h-20 w-20 items-center justify-center rounded-md bg-brand-600 text-white transition-transform group-hover:scale-105">
                                    <Play class="ml-1 h-8 w-8 fill-current" />
                                </span>
                            </span>
                            <span v-if="latest.duration" class="absolute bottom-3 right-3 rounded-md bg-board/85 px-2.5 py-1 text-sm font-bold tabular-nums">{{ latest.duration }}</span>
                        </span>
                        <span class="mt-6 block font-display text-3xl leading-tight text-neutral-900 group-hover:text-brand-700 sm:text-4xl" :title="latest.title">{{ sermonHeadline(latest.title) }}</span>
                        <span class="mt-2 block text-lg text-neutral-600">
                            <template v-if="latest.speaker">{{ latest.speaker }} · </template>{{ latest.date }}
                        </span>
                    </Link>

                    <div class="lg:col-span-5">
                        <p v-if="sermonsSubtitle" class="mb-6 text-lg leading-relaxed text-neutral-600">{{ sermonsSubtitle }}</p>
                        <ul v-if="moreSermons.length" class="divide-y divide-neutral-200 border-y border-neutral-200">
                            <li v-for="s in moreSermons" :key="s.id">
                                <Link :href="`/sermons/${s.slug ?? s.id}`" class="group grid grid-cols-[7rem_1fr] items-center gap-4 py-5 focus-visible:outline focus-visible:outline-2 focus-visible:outline-brand-600">
                                    <span class="relative block aspect-video overflow-hidden rounded bg-brand-900">
                                        <img v-if="s.thumbnail" :src="s.thumbnail" alt="" loading="lazy" decoding="async" class="h-full w-full object-cover" />
                                    </span>
                                    <span class="min-w-0">
                                        <span class="block font-bold leading-snug text-neutral-900 group-hover:text-brand-700 line-clamp-2" :title="s.title">{{ sermonHeadline(s.title) }}</span>
                                        <span class="mt-1 block text-sm text-neutral-500">{{ s.date }}</span>
                                    </span>
                                </Link>
                            </li>
                        </ul>
                        <p v-if="streams && livestreamCta" class="mt-8 text-lg leading-relaxed text-neutral-600">{{ livestreamCta }}</p>
                        <Link v-if="streams" href="/live" class="mt-6 inline-flex items-center gap-2 rounded-md border-2 border-brand-600 px-5 py-3 text-lg font-bold text-brand-700 hover:bg-brand-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600">
                            <Radio class="h-5 w-5" aria-hidden="true" /> Watch the service live
                        </Link>
                    </div>
                </div>
            </div>
        </section>

        <!-- ══ 6 · Ministries: the lines ══════════════════════════════════ -->
        <section v-if="ministryHighlights.length > 0 && sectionVisibility.ministry" class="border-t border-neutral-200 bg-neutral-50">
            <div class="mx-auto max-w-7xl px-6 py-20 lg:px-8 md:py-28">
                <SignHeading :icon="Users" :title="ministryHeading ?? 'Find your place'" href="/ministries" link-label="All ministries" />
                <p class="-mt-6 mb-12 max-w-2xl text-lg leading-relaxed text-neutral-600">
                    {{ ministryBody ?? "From worship to outreach, from youth to women's ministry — there is a place for every person in the family of God." }}
                </p>

                <ol class="grid gap-px overflow-hidden rounded-md border border-neutral-200 bg-neutral-200 sm:grid-cols-2">
                    <li v-for="(m, i) in ministryHighlights" :key="m.name" class="bg-white">
                        <Link href="/ministries" class="group flex h-full gap-5 p-6 transition-colors hover:bg-brand-50 sm:p-8 focus-visible:outline focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-brand-600">
                            <LineBadge :label="String(i + 1)" tone="light" size="lg" />
                            <span class="min-w-0">
                                <span class="block font-display text-2xl leading-tight text-neutral-900 group-hover:text-brand-700">{{ m.name }}</span>
                                <span v-if="m.description" class="mt-2 block text-base leading-relaxed text-neutral-600">{{ m.description }}</span>
                            </span>
                        </Link>
                    </li>
                </ol>
            </div>
        </section>

        <!-- ══ 7 · Testimonies (only when the church has added real ones) ══ -->
        <section v-if="testimonials.length > 0 && sectionVisibility.testimonials" class="border-t border-neutral-200 bg-white">
            <div class="mx-auto max-w-7xl px-6 py-20 lg:px-8 md:py-28">
                <SignHeading :icon="Quote" title="In their words" />
                <p v-if="testimonialsSubtitle" class="-mt-6 mb-10 max-w-2xl text-lg text-neutral-600">{{ testimonialsSubtitle }}</p>
                <div class="grid gap-10 md:grid-cols-3">
                    <figure v-for="t in testimonials" :key="t.name" class="border-t-4 border-brand-600 pt-6">
                        <blockquote class="text-xl leading-relaxed text-neutral-800">“{{ t.text }}”</blockquote>
                        <figcaption class="mt-5 font-bold text-neutral-900">{{ t.name }}</figcaption>
                    </figure>
                </div>
            </div>
        </section>

        <!-- ══ 8 · Notices ═══════════════════════════════════════════════ -->
        <section v-if="announcements.length > 0 && sectionVisibility.announcements" class="border-t border-neutral-200 bg-white">
            <div class="mx-auto max-w-7xl px-6 py-20 lg:px-8 md:py-24">
                <SignHeading :icon="Megaphone" title="Notices" href="/announcements" link-label="All notices" />
                <ul class="grid gap-x-12 md:grid-cols-2">
                    <li v-for="a in announcements" :key="a.id" class="border-t-2 border-neutral-900 py-6">
                        <Link href="/announcements" class="group block focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-brand-600">
                            <span class="text-sm font-bold uppercase tracking-wider text-brand-700">{{ (a as any).date }}</span>
                            <span class="mt-2 block font-display text-2xl leading-tight text-neutral-900 group-hover:text-brand-700">{{ a.title }}</span>
                            <span v-if="(a as any).excerpt" class="mt-2 block text-base leading-relaxed text-neutral-600 line-clamp-2">{{ (a as any).excerpt }}</span>
                        </Link>
                    </li>
                </ul>
            </div>
        </section>

        <!-- ══ 9 · Instagram ═════════════════════════════════════════════ -->
        <section v-if="instagramPosts.length > 0 && sectionVisibility.instagram" class="border-t border-neutral-200 bg-neutral-50">
            <div class="mx-auto max-w-7xl px-6 py-20 lg:px-8 md:py-24">
                <SignHeading :icon="Instagram" title="Follow along" :href="church.socials?.instagram ?? undefined" link-label="On Instagram" />
                <InstagramGallery :posts="instagramPosts" variant="strip" :limit="6" />
            </div>
        </section>

        <!-- ══ 10 · Closing sign ═════════════════════════════════════════ -->
        <section class="bg-brand-600 text-white">
            <div class="mx-auto grid max-w-7xl gap-10 px-6 py-20 lg:grid-cols-12 lg:items-end lg:px-8 md:py-28">
                <div class="lg:col-span-8">
                    <h2 class="font-display text-5xl leading-[0.95] md:text-7xl">We would love<br class="hidden sm:block"> to meet you.</h2>
                    <p class="mt-6 max-w-xl text-lg leading-relaxed text-white/85">
                        Searching for faith, for community, or just a place to belong — come as you are.
                    </p>
                </div>
                <div class="flex flex-wrap gap-3 lg:col-span-4 lg:justify-end">
                    <a href="#visit" class="inline-flex items-center gap-2 rounded-md bg-signal px-6 py-3.5 text-lg font-bold text-board focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-signal">
                        Plan your visit <ArrowRight class="h-5 w-5" aria-hidden="true" />
                    </a>
                    <Link href="/about" class="inline-flex items-center gap-2 rounded-md border-2 border-white/30 px-5 py-3 text-lg font-bold text-white hover:border-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                        About us
                    </Link>
                </div>
            </div>
        </section>
    </PublicLayout>
</template>
