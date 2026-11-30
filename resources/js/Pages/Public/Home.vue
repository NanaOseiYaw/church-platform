<script setup lang="ts">
import PublicLayout from '@/Layouts/PublicLayout.vue'
import SectionWrapper from '@/Components/UI/SectionWrapper.vue'
import SectionHeader from '@/Components/UI/SectionHeader.vue'
import AppButton from '@/Components/UI/AppButton.vue'
import EventCard from '@/Components/Cards/EventCard.vue'
import SermonCard from '@/Components/Cards/SermonCard.vue'
import AnnouncementCard from '@/Components/Cards/AnnouncementCard.vue'
import InstagramGallery from '@/Components/Public/InstagramGallery.vue'
import { useChurch } from '@/composables/useChurch'
import { sermonHeadline, normaliseCaps } from '@/composables/useSermonTitle'
import { Link } from '@inertiajs/vue3'
import { onSectionLinkClick, scrollToSection } from '@/composables/useSectionLink'
import type { Event, Sermon, Announcement, Stat, ServiceTime, Testimonial, MinistryHighlight, InstagramPost } from '@/types'
import { ArrowRight, Play, Pause, Calendar, Instagram, MapPin, Navigation } from 'lucide-vue-next'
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
    /** Answered "what to expect" fields from Settings → Homepage, in order. */
    visitInfo:           { key: string; label: string; text: string }[]
}>()

const { church, contact } = useChurch()

// Split tagline into "all-but-last-word" + "last-word." for the editorial headline.
// e.g. "A Place to Belong" → { start: "A Place to", last: "Belong." }
const heroHeadline = computed(() => {
    const words = (church.value.tagline || '').trim().split(/\s+/)
    if (words.length <= 1) return { start: '', last: words[0] ? words[0] + '.' : '' }
    return {
        start: words.slice(0, -1).join(' '),
        last:  words[words.length - 1] + '.',
    }
})

// Derive the main service day from service_times (first 'main' type, else first entry).
const mainServiceDay = computed(() => {
    if (!props.serviceTimes.length) return 'Sunday'
    const main = props.serviceTimes.find(s => (s as any).type === 'main') ?? props.serviceTimes[0]
    return (main as any).day ?? 'Sunday'
})

// ── Hero background video ────────────────────────────────────────────────────
// Optional. The hero image (or the gradient) is always the first thing painted;
// the video is only created after mount, and only for visitors who have not
// asked for reduced motion or reduced data. That decision is made before the
// <video> exists, so those visitors never download the file at all.
const heroVideoEl  = ref<HTMLVideoElement | null>(null)
const videoAllowed = ref(false)
const videoReady   = ref(false)   // fades in on `canplay`, so no black flash while it loads
const videoPaused  = ref(false)

// Arriving at /#plan-your-visit from another page (e.g. the phone menu):
// scroll once the page has laid out, since Inertia restores the top.
onMounted(() => {
    if (window.location.hash === '#plan-your-visit') {
        window.setTimeout(() => scrollToSection('plan-your-visit'), 50)
    }
})

onMounted(async () => {
    if (!props.heroVideo) return

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches
    const saveData      = (navigator as any).connection?.saveData === true
    if (reducedMotion || saveData) return

    videoAllowed.value = true
    await nextTick()

    // Autoplay is only permitted when muted. Vue sets `muted` as a property,
    // which some browsers do not count until playback is requested, so it is
    // set again here immediately before play() rather than trusted from markup.
    const el = heroVideoEl.value
    if (!el) return
    el.muted = true
    el.play().catch(() => { videoPaused.value = true })
})

// Moving content that runs longer than five seconds needs a way to stop it
// (WCAG 2.2.2), so the loop always has a visible pause control.
function toggleHeroVideo() {
    const el = heroVideoEl.value
    if (!el) return
    if (el.paused) { el.play().catch(() => {}); videoPaused.value = false }
    else           { el.pause();                videoPaused.value = true  }
}

const heroHasMedia = computed(() => !!props.heroImage || videoAllowed.value)

// Cards earn their space only when there are several ministries and each says
// something about itself; otherwise half-empty boxes, so a plain list instead.
const ministryAsCards = computed(() =>
    props.ministryHighlights.length >= 3
    && props.ministryHighlights.every(m => (m.description ?? '').trim() !== ''),
)
</script>

<template>
    <PublicLayout
        title="Home"
        :description="`${church.name} — ${church.tagline}.`"
    >
        <!-- ── Hero ──────────────────────────────────────────────────────────── -->
        <section
            class="relative min-h-[calc(100svh-4rem)] flex flex-col overflow-hidden"
            :class="props.heroImage ? '' : 'gradient-dark-mesh'"
            :style="props.heroImage ? { backgroundImage: `url(${props.heroImage})`, backgroundSize: 'cover', backgroundPosition: 'center' } : {}"
        >
            <!-- Background video, under the same scrim as the image. Decorative: hidden
                 from assistive technology and kept out of the tab order. -->
            <video
                v-if="videoAllowed && props.heroVideo"
                ref="heroVideoEl"
                :src="props.heroVideo"
                :poster="props.heroImage ?? undefined"
                class="absolute inset-0 w-full h-full object-cover pointer-events-none transition-opacity duration-700"
                :class="videoReady ? 'opacity-100' : 'opacity-0'"
                muted
                loop
                playsinline
                preload="auto"
                disablepictureinpicture
                disableremoteplayback
                aria-hidden="true"
                tabindex="-1"
                @canplay="videoReady = true"
                @error="videoAllowed = false"
            ></video>

            <!-- Dark overlay for legibility when an image or video is behind the text -->
            <!--
                Legibility layer. Phones: an even 55%, since the text covers the
                whole frame. From lg up the text sits on the left, so the shade
                is strongest there (never under 50% behind the headline) and
                lifts toward the right, where faces and movement show through.
            -->
            <div v-if="heroHasMedia" class="hero-scrim absolute inset-0 pointer-events-none" aria-hidden="true"></div>

            <!-- z-10 keeps the content above the image overlay and any future
                 decoration layered into the hero. -->
            <div class="relative z-10 mx-auto w-full max-w-7xl px-6 lg:px-8 flex-1 flex flex-col justify-center pt-16 sm:pt-24 pb-10 sm:pb-12">

                <!-- Eyebrow + live chip row -->
                <div class="flex flex-wrap items-center gap-4 md:gap-8 mb-6 sm:mb-8 reveal">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="text-xs font-semibold tracking-[0.2em] uppercase text-brand-400 whitespace-nowrap">
                            {{ church.name }}
                        </span>
                    </div>
                    <div v-if="props.hasLivestream && sectionVisibility.livestream" class="inline-flex items-center gap-2 bg-white/5 border border-white/10 rounded-full px-3.5 py-1.5 shrink-0">
                        <span class="w-1.5 h-1.5 bg-brand-300 rounded-full shrink-0" aria-hidden="true"></span>
                        <span class="text-xs text-white/75 whitespace-nowrap">Live every {{ mainServiceDay }}</span>
                    </div>
                </div>

                <!-- Massive editorial headline — driven by church.tagline -->
                <h1 class="font-display leading-[0.95] tracking-tight text-balance mb-6 sm:mb-8 reveal reveal-delay-1"
                    style="font-size: clamp(2.5rem, 11vw, 8.5rem);">
                    <span v-if="heroHeadline.start" class="block text-white">{{ heroHeadline.start }}</span>
                    <span class="block gradient-text-light">{{ heroHeadline.last }}</span>
                </h1>

                <!-- Subhead + CTA side-by-side on desktop -->
                <div class="grid gap-6 mb-8 sm:mb-10 reveal reveal-delay-2">
                    <p class="text-base sm:text-lg text-white/75 leading-relaxed max-w-lg">
                        {{ heroDescription ?? church.description ?? 'A community united in faith, purpose, and love — welcoming all who seek to know God.' }}
                    </p>
                    <!-- Phones: the next step follows the welcome. From md up it moves
                         down into the Join us row, beside the times it acts on. -->
                    <div class="flex flex-wrap items-center gap-3 shrink-0 md:hidden">
                        <!-- A plain anchor: Inertia's Link would re-request the page for a hash. -->
                        <a
                            href="#plan-your-visit"
                            @click="onSectionLinkClick($event, 'plan-your-visit')"
                            class="inline-flex items-center justify-center gap-2 rounded-lg bg-brand-600 px-7 py-3.5 text-base font-medium text-white shadow-sm transition-colors duration-200 hover:bg-brand-700 active:bg-brand-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-brand-900"
                        >
                            I'm New Here
                            <ArrowRight class="w-4 h-4" aria-hidden="true" />
                        </a>
                        <AppButton
                            v-if="props.hasLivestream && sectionVisibility.livestream"
                            href="/live"
                            size="lg"
                            variant="outline"
                            class="!border-white/20 !text-white/70 hover:!text-white hover:!bg-white/10 hover:!border-white/30"
                        >
                            <Play class="w-4 h-4" />
                            Watch Service
                        </AppButton>
                    </div>
                </div>

                <!-- Bottom divider row: stats + service times -->
                <div class="flex flex-wrap items-center justify-between gap-y-5 gap-x-8 pt-6 sm:pt-8 border-t border-white/8 reveal reveal-delay-3">
                    <!-- Stats — shown only when configured in Settings → Homepage -->
                    <div v-if="stats.length > 0" class="flex flex-wrap gap-x-8 gap-y-3">
                        <div v-for="stat in stats" :key="stat.label" class="flex items-baseline gap-2">
                            <span class="font-display text-xl text-white">{{ stat.value }}</span>
                            <span class="text-xs text-white/55">{{ stat.label }}</span>
                        </div>
                    </div>
                    <!--
                        Service times. This is practical information a visitor is
                        actively looking for, so it is sized and weighted to be read
                        rather than treated as decoration. Contrast is set for the
                        worst case — a light hero photo behind the scrim.
                    -->
                    <!-- Join us: when, where, and the way there, in the first screen. -->
                    <div class="flex w-full flex-col gap-4 sm:flex-row sm:flex-wrap sm:items-center sm:justify-between">
                        <div class="flex flex-col gap-2.5">
                            <ul v-if="serviceTimes.length" class="flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:gap-x-6" aria-label="Service times">
                                <li
                                    v-for="service in serviceTimes"
                                    :key="service.day"
                                    class="flex items-center gap-2.5 text-base sm:text-lg"
                                >
                                    <Calendar class="w-[1.1em] h-[1.1em] text-brand-300 shrink-0" aria-hidden="true" />
                                    <span class="font-semibold text-white">{{ service.day }}</span>
                                    <span class="whitespace-nowrap text-white">{{ (service.times ?? []).join(' · ') }}</span>
                                </li>
                            </ul>
                            <p v-if="contact.address" class="flex items-start gap-2.5 text-base sm:text-lg text-white/90">
                                <MapPin class="mt-[0.2em] w-[1.1em] h-[1.1em] text-brand-300 shrink-0" aria-hidden="true" />
                                <span>{{ contact.address }}</span>
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-3 self-start sm:self-auto">
                        <a
                            href="#plan-your-visit"
                            @click="onSectionLinkClick($event, 'plan-your-visit')"
                            class="hidden md:inline-flex items-center justify-center gap-2 rounded-lg bg-brand-600 px-6 py-3 text-base font-medium text-white shadow-sm transition-colors duration-200 hover:bg-brand-700 active:bg-brand-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-brand-900"
                        >
                            I'm New Here
                            <ArrowRight class="w-4 h-4" aria-hidden="true" />
                        </a>
                        <span v-if="props.hasLivestream && sectionVisibility.livestream" class="hidden md:contents">
                            <AppButton
                                href="/live"
                                variant="outline"
                                class="!border-white/20 !bg-transparent !text-white/80 hover:!text-white hover:!bg-white/10 hover:!border-white/30 min-h-11"
                            >
                                <Play class="w-4 h-4" aria-hidden="true" />
                                Watch Service
                            </AppButton>
                        </span>
                        <a
                            v-if="contact.mapsUrl"
                            :href="contact.mapsUrl"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg border border-white/30 px-5 py-2.5 text-sm font-semibold text-white transition-colors duration-200 hover:border-white/60 hover:bg-white/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white md:py-3 md:text-base lg:bg-black/30"
                        >
                            <Navigation class="w-4 h-4" aria-hidden="true" />
                            Get directions
                            <span class="sr-only">(opens in a map)</span>
                        </a>
                        <AppButton v-else href="/contact" variant="ghost" size="sm"
                            class="!text-white/85 hover:!text-white hover:!bg-white/15 min-h-11">
                            How to find us <ArrowRight class="w-3.5 h-3.5" aria-hidden="true" />
                        </AppButton>
                        </div>
                    </div>
                </div>
            </div>

            <button
                v-if="videoAllowed && videoReady"
                type="button"
                class="absolute bottom-4 right-4 z-20 inline-flex items-center justify-center w-11 h-11 rounded-full bg-black/40 text-white/80 border border-white/15 backdrop-blur-sm hover:bg-black/60 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-white transition-colors"
                :aria-label="videoPaused ? 'Play background video' : 'Pause background video'"
                @click="toggleHeroVideo"
            >
                <Play v-if="videoPaused" class="w-3.5 h-3.5" aria-hidden="true" />
                <Pause v-else class="w-3.5 h-3.5" aria-hidden="true" />
            </button>
        </section>

        <!--
            ── Latest Sermons ──────────────────────────────────────────────────
            Second on the page: the sermon thumbnails are the first real faces of
            worship a visitor sees. The newest leads at size; the others follow
            as a short list beside the heading.
        -->
        <SectionWrapper v-if="latestSermons.length > 0 && sectionVisibility.sermons" bg="surface">
            <div class="grid gap-10 lg:grid-cols-12 lg:gap-x-12 lg:gap-y-8">
                <SectionHeader
                    eyebrow="Messages"
                    title="Recent Sermons"
                    :subtitle="sermonsSubtitle ?? 'Grow in faith with teaching that is rooted in scripture and relevant to your life.'"
                    href="/sermons"
                    link-label="All sermons"
                    stacked
                    class="!mb-0 lg:col-span-5 lg:col-start-8 lg:row-start-1"
                />
                <SermonCard
                    :sermon="latestSermons[0]"
                    featured
                    class="reveal self-start lg:col-span-7 lg:col-start-1 lg:row-span-2 lg:row-start-1"
                />
                <ul
                    v-if="latestSermons.length > 1"
                    class="self-start divide-y divide-neutral-200 border-y border-neutral-200 lg:self-end lg:col-span-5 lg:col-start-8 lg:row-start-2"
                >
                    <li v-for="s in latestSermons.slice(1)" :key="s.id">
                        <a
                            :href="`/sermons/${s.slug ?? s.id}`"
                            class="group flex items-center gap-4 py-4 rounded-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500"
                        >
                            <span class="relative aspect-video w-32 shrink-0 overflow-hidden rounded-lg bg-neutral-900 sm:w-40">
                                <img
                                    v-if="s.thumbnail"
                                    :src="s.thumbnail"
                                    alt=""
                                    loading="lazy"
                                    decoding="async"
                                    class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-[1.04]"
                                />
                            </span>
                            <span class="min-w-0">
                                <span class="block font-semibold leading-snug text-neutral-900 line-clamp-2 group-hover:text-brand-700" :title="s.title">
                                    {{ sermonHeadline(s.title) }}
                                </span>
                                <span class="mt-1 block text-sm text-neutral-600">{{ s.date }}</span>
                            </span>
                        </a>
                    </li>
                </ul>
            </div>
        </SectionWrapper>

        <!-- ── Featured Events ────────────────────────────────────────────────── -->
        <SectionWrapper v-if="featuredEvents.length > 0 && sectionVisibility.events" bg="white">
            <!-- A single event sits beside the heading instead of leaving most of a row empty. -->
            <div v-if="featuredEvents.length === 1" class="grid items-center gap-10 lg:grid-cols-12 lg:gap-12">
                <SectionHeader
                    eyebrow="What's On"
                    title="Upcoming Events"
                    :subtitle="eventsSubtitle ?? 'Join us for worship, community, and service. There is always something happening.'"
                    href="/events"
                    link-label="All events"
                    stacked
                    class="!mb-0 lg:col-span-5"
                />
                <EventCard :event="featuredEvents[0]" class="reveal lg:col-span-6 lg:col-start-7" />
            </div>
            <template v-else>
                <SectionHeader
                    eyebrow="What's On"
                    title="Upcoming Events"
                    :subtitle="eventsSubtitle ?? 'Join us for worship, community, and service. There is always something happening.'"
                    href="/events"
                    link-label="All events"
                />
                <div class="grid grid-cols-1 gap-6 sm:grid-cols-2" :class="featuredEvents.length >= 3 ? 'lg:grid-cols-3' : ''">
                    <EventCard
                        v-for="(event, i) in featuredEvents"
                        :key="event.id"
                        :event="event"
                        class="reveal"
                        :class="`reveal-delay-${i + 1}`"
                    />
                </div>
            </template>
        </SectionWrapper>

        <!-- ── Ministry Highlights ────────────────────────────────────────────── -->
        <section v-if="ministryHighlights.length > 0 && sectionVisibility.ministry" class="gradient-dark-mesh py-24 md:py-32 relative overflow-hidden">
            <div class="relative mx-auto max-w-7xl px-6 lg:px-8">
                <div class="grid lg:grid-cols-2 gap-16 items-center">
                    <div class="reveal">
                        <div class="flex items-center gap-3 mb-6">
                            <span class="text-xs font-semibold tracking-[0.2em] uppercase text-brand-400">Community</span>
                        </div>
                        <h2 class="text-4xl md:text-5xl font-display text-white leading-tight mb-6">
                            {{ ministryHeading ?? 'Find your place in our community.' }}
                        </h2>
                        <!-- Neutral fallback: it must not name ministries this church may not have. -->
                        <p class="text-white/75 text-lg leading-relaxed mb-8">
                            {{ ministryBody ?? 'There is a place for every person in the family of God.' }}
                        </p>
                        <Link
                            href="/ministries"
                            class="group inline-flex items-center gap-1.5 py-2 font-semibold text-white hover:text-brand-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white rounded-sm"
                        >
                            All ministries
                            <ArrowRight class="w-4 h-4 transition-transform duration-200 group-hover:translate-x-0.5" aria-hidden="true" />
                        </Link>
                    </div>

                    <!-- Enough ministries with descriptions: cards. -->
                    <div v-if="ministryAsCards" class="grid grid-cols-1 sm:grid-cols-2 gap-3 reveal reveal-delay-2">
                        <Link
                            v-for="ministry in ministryHighlights"
                            :key="ministry.name"
                            href="/ministries"
                            class="group block rounded-2xl p-6 border border-white/10 bg-white/5 hover:bg-white/10 hover:-translate-y-1 transition-all duration-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white"
                        >
                            <span class="flex items-center justify-between gap-3 text-white font-semibold mb-2">
                                {{ normaliseCaps(ministry.name) }}
                                <ArrowRight class="w-4 h-4 shrink-0 text-white/50 transition-transform duration-200 group-hover:translate-x-0.5 group-hover:text-white" aria-hidden="true" />
                            </span>
                            <span v-if="ministry.description" class="block text-white/75 text-sm leading-relaxed">{{ ministry.description }}</span>
                        </Link>
                    </div>

                    <!-- Few ministries, or no descriptions yet: a plain list, no empty boxes. -->
                    <ul v-else class="divide-y divide-white/10 border-y border-white/10 reveal reveal-delay-2">
                        <li v-for="ministry in ministryHighlights" :key="ministry.name">
                            <Link
                                href="/ministries"
                                class="group flex items-center justify-between gap-4 py-5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white rounded-sm"
                            >
                                <span class="min-w-0">
                                    <span class="block font-display text-2xl text-white group-hover:text-brand-200">{{ normaliseCaps(ministry.name) }}</span>
                                    <span v-if="ministry.description" class="mt-1 block text-sm leading-relaxed text-white/75">{{ ministry.description }}</span>
                                </span>
                                <ArrowRight class="w-5 h-5 shrink-0 text-white/50 transition-transform duration-200 group-hover:translate-x-1 group-hover:text-white" aria-hidden="true" />
                            </Link>
                        </li>
                    </ul>
                </div>
            </div>
        </section>

        <!-- ── Testimonials — hidden until admin adds some via Settings → Homepage ── -->
        <SectionWrapper v-if="testimonials.length > 0 && sectionVisibility.testimonials" bg="white" centered>
            <SectionHeader
                eyebrow="Community Stories"
                title="Lives being changed."
                :subtitle="testimonialsSubtitle ?? 'Hear from people whose lives have been transformed by faith and community.'"
                centered
            />
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div
                    v-for="(t, i) in testimonials"
                    :key="t.name"
                    class="relative bg-neutral-50 border border-neutral-100 rounded-2xl p-7 text-left hover:shadow-elevated hover:-translate-y-0.5 transition-all duration-300 reveal"
                    :class="`reveal-delay-${i + 1}`"
                >
                    <!-- Large quote mark -->
                    <div class="font-display text-5xl text-brand-200 leading-none mb-4 select-none" aria-hidden="true">"</div>
                    <p class="text-neutral-600 leading-relaxed text-sm mb-6">{{ t.text }}</p>
                    <div class="flex items-center gap-3 pt-4 border-t border-neutral-100">
                        <div class="w-9 h-9 rounded-full gradient-brand flex items-center justify-center shrink-0">
                            <span class="text-white text-xs font-bold">{{ t.name[0] }}</span>
                        </div>
                        <p class="text-sm font-semibold text-neutral-900">{{ t.name }}</p>
                    </div>
                </div>
            </div>
        </SectionWrapper>

        <!-- ── Announcements ──────────────────────────────────────────────────── -->
        <SectionWrapper v-if="announcements.length > 0 && sectionVisibility.announcements" bg="surface" size="sm">
            <SectionHeader
                eyebrow="Stay Informed"
                title="Latest Announcements"
                href="/announcements"
                link-label="All announcements"
            />
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <AnnouncementCard
                    v-for="(ann, i) in announcements"
                    :key="ann.id"
                    :announcement="ann"
                    class="reveal"
                    :class="`reveal-delay-${i + 1}`"
                />
            </div>
        </SectionWrapper>

        <!--
            ── Instagram ───────────────────────────────────────────────────────
            The six newest posts, pulled automatically from the church's
            Instagram. Absent entirely — no empty frame — when there is nothing
            cached yet, Instagram is not connected, or the section is switched
            off in Settings → Homepage.
        -->
        <SectionWrapper v-if="instagramPosts.length > 0 && sectionVisibility.instagram" bg="white" size="sm">
            <SectionHeader
                eyebrow="Instagram"
                title="Follow along"
                :href="church.socials?.instagram || undefined"
                link-label="Follow on Instagram"
                external
            >
                <template #icon><Instagram class="w-4 h-4" aria-hidden="true" /></template>
            </SectionHeader>
            <InstagramGallery :posts="instagramPosts" variant="strip" :limit="6" />
        </SectionWrapper>

        <!-- ── Livestream CTA ─────────────────────────────────────────────────── -->
        <section v-if="props.hasLivestream && sectionVisibility.livestream" class="gradient-dark-mesh relative overflow-hidden">
            <div class="absolute inset-0 pointer-events-none" aria-hidden="true">
                <div class="absolute inset-0" style="background: radial-gradient(ellipse 55% 65% at 85% 50%, rgba(30,90,168,0.22) 0%, transparent 70%);"></div>
            </div>
            <div class="relative mx-auto max-w-7xl px-6 lg:px-8 py-24 md:py-32 grid lg:grid-cols-2 gap-12 items-center">
                <div>
                    <div class="inline-flex items-center gap-2.5 bg-white/8 border border-white/10 rounded-full px-4 py-2 mb-6">
                        <span class="w-2 h-2 bg-brand-300 rounded-full" aria-hidden="true"></span>
                        <span class="text-white/75 text-sm">Live every {{ mainServiceDay }}</span>
                    </div>
                    <h2 class="text-4xl md:text-5xl font-display text-white leading-tight mb-5">
                        Can't join us in person?<br />Watch online.
                    </h2>
                    <p class="text-white/70 leading-relaxed mb-8 text-lg">
                        {{ livestreamCta ?? 'Experience our Sunday services from anywhere in the world. Same community, same presence, wherever you are.' }}
                    </p>
                    <div class="flex flex-wrap gap-3">
                        <AppButton href="/live" size="lg" variant="primary">
                            <Play class="w-4 h-4" />
                            Watch Live Stream
                        </AppButton>
                        <AppButton href="/sermons" size="lg" variant="ghost" class="!text-white/60 hover:!text-white hover:!bg-white/10">
                            Browse Sermons
                        </AppButton>
                    </div>
                </div>
                <div class="hidden lg:flex justify-end">
                    <div class="w-72 h-72 rounded-3xl bg-white/5 border border-white/10 flex items-center justify-center backdrop-blur-sm">
                        <Link
                            href="/live"
                            aria-label="Watch the live stream"
                            class="w-20 h-20 rounded-full gradient-brand flex items-center justify-center shadow-2xl hover:scale-105 transition-transform duration-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-4 focus-visible:ring-offset-neutral-950"
                        >
                            <Play class="w-8 h-8 text-white ml-1" aria-hidden="true" />
                        </Link>
                    </div>
                </div>
            </div>
        </section>

        <!-- ── Final CTA ──────────────────────────────────────────────────────── -->
        <!-- Plan your visit: where "I'm New Here" lands. Only settings-backed facts. -->
        <SectionWrapper id="plan-your-visit" bg="white" centered class="scroll-mt-16 focus:outline-none">
            <div class="max-w-2xl mx-auto">
                <div class="flex items-center justify-center gap-3 mb-6">
                    <span class="text-xs font-semibold tracking-[0.2em] uppercase text-brand-600">New Here?</span>
                </div>
                <h2 class="text-4xl md:text-5xl font-display text-neutral-900 leading-tight mb-5 text-balance">
                    We would love to meet you.
                </h2>
                <p class="text-lg text-neutral-600 leading-relaxed mb-10">
                    Whether you are searching for faith, community, or just a friendly place to belong —
                    you are welcome here. Come as you are.
                </p>

                <dl
                    v-if="serviceTimes.length || contact.address || visitInfo.length"
                    class="mx-auto mb-10 grid max-w-xl gap-px overflow-hidden rounded-xl border border-neutral-200 bg-neutral-200 text-left sm:grid-cols-2"
                >
                    <div v-if="serviceTimes.length" class="bg-neutral-50 p-6" :class="contact.address ? '' : 'sm:col-span-2'">
                        <dt class="text-sm font-semibold text-neutral-900">When</dt>
                        <dd v-for="service in serviceTimes" :key="service.day" class="mt-2 text-neutral-600">
                            <span class="font-medium text-neutral-900">{{ service.day }}</span>
                            {{ (service.times ?? []).join(' · ') }}
                        </dd>
                    </div>
                    <div v-if="contact.address" class="bg-neutral-50 p-6" :class="serviceTimes.length ? '' : 'sm:col-span-2'">
                        <dt class="text-sm font-semibold text-neutral-900">Where</dt>
                        <dd class="mt-2 text-neutral-600">{{ contact.address }}</dd>
                        <dd v-if="contact.mapsUrl" class="mt-3">
                            <a
                                :href="contact.mapsUrl"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="-my-2.5 inline-flex items-center gap-1.5 py-2.5 font-semibold text-brand-700 underline decoration-brand-300 underline-offset-4 hover:decoration-brand-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 rounded-sm"
                            >
                                Get directions <ArrowRight class="w-4 h-4" aria-hidden="true" />
                                <span class="sr-only">(opens in a map)</span>
                            </a>
                        </dd>
                    </div>
                    <!--
                        What to expect: answers the church has written in Settings →
                        Homepage. Unanswered questions are absent, never filled in.
                    -->
                    <div
                        v-for="item in visitInfo"
                        :key="item.key"
                        class="bg-white px-6 py-4 sm:col-span-2 sm:grid sm:grid-cols-[8.5rem_1fr] sm:gap-4"
                    >
                        <dt class="text-sm font-semibold text-neutral-900 sm:pt-0.5">{{ item.label }}</dt>
                        <dd class="mt-1 text-neutral-600 sm:mt-0">{{ item.text }}</dd>
                    </div>
                </dl>

                <!-- Equal full-width buttons on a phone, side by side from small tablets up. -->
                <div class="mx-auto flex max-w-xl flex-col gap-3 sm:max-w-none sm:flex-row sm:justify-center">
                    <AppButton href="/contact?subject=Planning%20my%20first%20visit" size="lg" variant="primary">
                        Let us know you're coming
                        <ArrowRight class="w-4 h-4" aria-hidden="true" />
                    </AppButton>
                    <AppButton href="/about" size="lg" variant="outline">
                        Learn About Us
                    </AppButton>
                </div>
            </div>
        </SectionWrapper>
    </PublicLayout>
</template>
