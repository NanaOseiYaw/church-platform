<script setup lang="ts">
/**
 * Ministries: a rounded photo hero, a centred heading, then the five
 * ministries of The Church of Pentecost as a row of large photo cards that
 * scrolls sideways (swipe on a phone, arrows on a computer). Each card opens
 * that ministry's own page. The list is fixed in App\Support\Ministries.
 */
import { nextTick, onBeforeUnmount, onMounted, ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import PublicLayout from '@/Layouts/PublicLayout.vue'
import SectionWrapper from '@/Components/UI/SectionWrapper.vue'
import PageHero from '@/Components/UI/PageHero.vue'
import AppButton from '@/Components/UI/AppButton.vue'
import type { Ministry } from '@/types'
import { useChurch } from '@/composables/useChurch'
import { Music, Zap, Heart, Globe, Users, Star, ArrowRight, ChevronLeft, ChevronRight } from 'lucide-vue-next'

const props = defineProps<{ ministries: Ministry[] }>()

const { church } = useChurch()

const iconMap: Record<string, any> = { music: Music, zap: Zap, heart: Heart, globe: Globe, users: Users, star: Star }

// ── Sideways scrolling ────────────────────────────────────────────────────────
const track    = ref<HTMLElement | null>(null)
const atStart  = ref(true)
const atEnd    = ref(true)

function measure() {
    const el = track.value
    if (!el) return
    atStart.value = el.scrollLeft <= 4
    atEnd.value   = el.scrollLeft + el.clientWidth >= el.scrollWidth - 4
}

/** Move by one card. */
function step(dir: 1 | -1) {
    const el = track.value
    if (!el) return
    const card = el.querySelector('li') as HTMLElement | null
    const gap  = parseFloat(getComputedStyle(el).columnGap) || 0
    el.scrollBy({ left: dir * ((card?.offsetWidth ?? el.clientWidth) + gap), behavior: 'smooth' })
}

onMounted(async () => {
    await nextTick()
    measure()
    window.addEventListener('resize', measure)
})
onBeforeUnmount(() => window.removeEventListener('resize', measure))
</script>

<template>
    <PublicLayout title="Ministries" :description="`Explore our ministries and find where you belong at ${church.name}.`">

        <PageHero variant="inset" title="Ministries" />

        <SectionWrapper bg="white">
            <div class="mx-auto mb-12 max-w-2xl text-center">
                <p class="mb-4 text-xs font-semibold tracking-[0.2em] uppercase text-brand-600">Our Ministries</p>
                <h2 class="text-3xl md:text-4xl font-display text-neutral-900 text-balance">There's a place for you</h2>
                <p class="mt-4 text-lg text-neutral-600">
                    Like every assembly of The Church of Pentecost, we have five ministries. Find the one for you.
                </p>
            </div>

            <div v-if="ministries.length" class="relative">
                <ul
                    ref="track"
                    class="scrollbar-none -mx-6 flex snap-x snap-mandatory gap-5 overflow-x-auto scroll-px-6 px-6 pb-2 lg:mx-0 lg:scroll-px-0 lg:px-0"
                    @scroll.passive="measure"
                >
                    <li
                        v-for="ministry in props.ministries"
                        :key="ministry.slug"
                        class="group relative aspect-[20/19] w-[82%] shrink-0 snap-start overflow-hidden rounded-2xl sm:w-[calc(50%-10px)] lg:w-[calc((100%-40px)/3)]"
                    >
                        <img
                            v-if="ministry.image"
                            :src="ministry.image"
                            alt=""
                            loading="lazy"
                            decoding="async"
                            class="absolute inset-0 h-full w-full object-cover transition-transform duration-700 group-hover:scale-105"
                        />
                        <!-- No photo yet: the ministry's icon on the brand colour. -->
                        <div v-else class="absolute inset-0 flex items-center justify-center gradient-dark-mesh" aria-hidden="true">
                            <component :is="iconMap[ministry.icon] ?? Users" class="h-24 w-24 text-white/15" />
                        </div>
                        <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/20 to-transparent" aria-hidden="true"></div>

                        <div class="absolute inset-x-0 bottom-0 flex flex-col items-center gap-3 p-6 text-center">
                            <p v-if="ministry.shortName" class="text-xs font-semibold tracking-[0.2em] uppercase text-brand-200">{{ ministry.shortName }}</p>
                            <h3 class="text-2xl font-display text-white text-balance">{{ ministry.name }}</h3>
                            <p class="text-sm leading-relaxed text-white/85 line-clamp-2">{{ ministry.summary }}</p>
                            <!-- The link's ::after covers the whole card, so the photo is clickable too. -->
                            <Link
                                :href="ministry.href"
                                class="mt-1 rounded-md bg-brand-600 px-5 py-2.5 text-xs font-bold uppercase tracking-wider text-white transition-colors hover:bg-brand-500 after:absolute after:inset-0 after:content-[''] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white"
                            >
                                Learn more<span class="sr-only"> about {{ ministry.name }}</span>
                            </Link>
                        </div>
                    </li>
                </ul>

                <!-- Arrows: only when there is more to see, and not on touch-sized screens. -->
                <button
                    v-if="!(atStart && atEnd)"
                    type="button"
                    aria-label="Previous ministries"
                    class="absolute left-2 top-1/2 hidden h-11 w-11 -translate-y-1/2 items-center justify-center rounded-full bg-white text-neutral-900 shadow-elevated transition disabled:opacity-0 md:inline-flex lg:-left-5"
                    :disabled="atStart"
                    @click="step(-1)"
                >
                    <ChevronLeft class="h-5 w-5" aria-hidden="true" />
                </button>
                <button
                    v-if="!(atStart && atEnd)"
                    type="button"
                    aria-label="Next ministries"
                    class="absolute right-2 top-1/2 hidden h-11 w-11 -translate-y-1/2 items-center justify-center rounded-full bg-white text-neutral-900 shadow-elevated transition disabled:opacity-0 md:inline-flex lg:-right-5"
                    :disabled="atEnd"
                    @click="step(1)"
                >
                    <ChevronRight class="h-5 w-5" aria-hidden="true" />
                </button>
            </div>
        </SectionWrapper>

        <!-- CTA -->
        <SectionWrapper bg="surface" centered size="sm">
            <div class="flex items-center justify-center gap-3 mb-5">
                <span class="text-xs font-semibold tracking-[0.2em] uppercase text-brand-600">Get Connected</span>
            </div>
            <h2 class="text-3xl font-display text-neutral-900 mb-4">Not sure where to start?</h2>
            <p class="text-neutral-600 mb-7 max-w-sm mx-auto">Reach out to us and we will help you find the right fit for your season of life.</p>
            <AppButton href="/contact" variant="primary">
                Get Connected <ArrowRight class="w-4 h-4" aria-hidden="true" />
            </AppButton>
        </SectionWrapper>
    </PublicLayout>
</template>
