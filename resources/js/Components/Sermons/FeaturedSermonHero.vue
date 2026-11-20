<script setup lang="ts">
/**
 * The featured sermon as a large photo banner: the video's YouTube thumbnail
 * fills a rounded card, a black wash comes in from the left, and the title sits
 * over it in big, tight type with the description underneath.
 *
 * On a phone the text spans the full width, so the wash comes up from the
 * bottom instead of in from the side.
 */
import { computed } from 'vue'
import { Play } from 'lucide-vue-next'
import type { PublicSermon } from '@/types'

const props = defineProps<{
    sermon: PublicSermon
    /** Shown under the title when the sermon has no description of its own. */
    fallbackText?: string | null
}>()

const text = computed(() => props.sermon.description?.trim() || props.fallbackText || '')

// YouTube titles carry the whole livestream label, e.g.
// "SELA HAMMAHLEKOTH || SUNDAY SERVICE || THE COP AMSTERDAM CENTRAL || 16 AUGUST 2026".
// The banner shows the sermon's name — the part before the first separator —
// because the date and speaker are already in the line underneath.
const headline = computed(() => {
    const first = props.sermon.title.split(/\s*(?:\|\||\||\s[–—]\s)\s*/).find(s => s.trim().length > 0)?.trim()
    return first && first.length >= 3 ? first : props.sermon.title
})

// Big type only works while the title stays a few lines long and every word
// fits on a line; a long title, or one long word, steps down a size instead.
const titleSize = computed(() => {
    const n       = headline.value.length
    const longest = Math.max(...headline.value.split(/\s+/).map(w => w.length))
    if (n > 70 || longest > 14) return 'text-2xl sm:text-4xl lg:text-5xl'
    if (n > 40 || longest > 10) return 'text-3xl sm:text-5xl lg:text-6xl'
    return 'text-4xl sm:text-6xl lg:text-7xl'
})

const meta = computed(() =>
    [props.sermon.speaker, props.sermon.preached_at_formatted, props.sermon.duration].filter(Boolean).join(' · ')
)
</script>

<template>
    <a
        :href="`/sermons/${sermon.slug ?? sermon.id}`"
        class="group relative flex w-full overflow-hidden rounded-2xl bg-neutral-950 min-h-[520px] sm:min-h-[460px] lg:min-h-0 lg:aspect-[21/10] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-brand-500"
    >
        <!-- On wide screens the photo starts a little in from the left, so the
             faces in a thumbnail sit to the right of the text, not under it. -->
        <img
            v-if="sermon.thumbnail"
            :src="sermon.thumbnail"
            alt=""
            class="absolute inset-0 h-full w-full object-cover object-center transition-transform duration-1000 group-hover:scale-[1.03] lg:left-[25%] lg:w-[75%] lg:object-right"
        />
        <div v-else class="absolute inset-0 gradient-dark-mesh" aria-hidden="true"></div>

        <!-- Wash: from the bottom on small screens, from the left on large ones. -->
        <div class="absolute inset-0 bg-gradient-to-t from-black via-black/75 to-black/10 lg:hidden" aria-hidden="true"></div>
        <div class="absolute inset-0 hidden lg:block bg-gradient-to-r from-black from-[28%] via-black/80 via-[48%] to-transparent to-[80%]" aria-hidden="true"></div>

        <div class="relative flex w-full flex-col justify-end p-7 sm:p-10 lg:justify-center lg:p-20">
            <div class="max-w-xl">
                <p class="mb-5 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs font-semibold uppercase tracking-[0.2em] text-brand-300">
                    <span>{{ sermon.is_featured ? 'Featured sermon' : 'Latest sermon' }}</span>
                    <span v-if="sermon.series" class="text-white/50">{{ sermon.series }}</span>
                </p>

                <h2 class="font-display text-white leading-[1.02] line-clamp-4 break-words" :class="titleSize" :title="sermon.title">
                    {{ headline }}
                </h2>

                <p v-if="text" class="mt-6 max-w-md text-base leading-relaxed text-white/85 line-clamp-3 sm:text-lg">
                    {{ text }}
                </p>

                <div class="mt-8 flex flex-wrap items-center gap-x-5 gap-y-3">
                    <span class="inline-flex items-center gap-2 rounded-full bg-white px-5 py-2.5 text-sm font-semibold text-neutral-900 transition-colors duration-300 group-hover:bg-brand-500 group-hover:text-white">
                        <Play class="h-4 w-4 fill-current" aria-hidden="true" />
                        Watch now
                    </span>
                    <span v-if="meta" class="text-sm text-white/65">{{ meta }}</span>
                </div>
            </div>
        </div>
    </a>
</template>
