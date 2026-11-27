<script setup lang="ts">
/**
 * The departure board: every weekly service as a lettered line with its time
 * and a live status. Rows tick in once, split-flap style, when the board first
 * appears; after that, only a status that actually changes moves. With reduced
 * motion the board is simply there.
 *
 * No services configured → one honest row saying so, never placeholder times.
 */
import { onMounted, ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import LineBadge from '@/Components/Wayfinding/LineBadge.vue'
import type { BoardRow } from '@/composables/useServiceSchedule'

defineProps<{
    rows: BoardRow[]
    /** Shows "Live now" in the header while a service is on, when the church streams. */
    live?: boolean
}>()

// The flip plays only when the board is on screen as the page opens (beside
// the sign on a computer), decided on mount before the first paint so nothing
// jumps. Anywhere else (below the fold on a phone, reduced motion, automated
// browsers) the rows are simply shown: no state ever hides them waiting for
// an event that might not come.
const root = ref<HTMLElement | null>(null)
const flipping = ref(false)
onMounted(() => {
    if (!root.value || navigator.webdriver) return
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return
    const r = root.value.getBoundingClientRect()
    flipping.value = r.top < window.innerHeight * 0.75 && r.bottom > 0
})
</script>

<template>
    <div ref="root" class="flex h-full flex-col bg-board text-white" :class="{ 'is-flipping': flipping }">
        <div class="flex items-center justify-between border-b border-board-line px-6 py-5 sm:px-8">
            <h2 class="text-sm font-bold uppercase tracking-[0.18em] text-signal">Next services</h2>
            <Link
                v-if="live"
                href="/live"
                class="inline-flex items-center gap-2 rounded-md bg-signal px-3 py-1.5 text-sm font-bold text-board focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-signal"
            >
                <span class="h-2 w-2 rounded-full bg-board motion-safe:animate-pulse" aria-hidden="true"></span>
                Live now
            </Link>
        </div>

        <ol v-if="rows.length" class="divide-y divide-board-line" aria-label="Weekly services">
            <li
                v-for="(row, i) in rows"
                :key="row.line"
                class="board-row grid grid-cols-[auto_1fr_auto] items-center gap-x-4 px-6 py-4 sm:gap-x-5 sm:px-8 sm:py-5"
                :style="{ animationDelay: `${120 + i * 110}ms` }"
            >
                <LineBadge :label="row.line" tone="board" />
                <div class="min-w-0">
                    <p class="truncate text-lg font-bold text-white sm:text-xl">{{ row.day }}</p>
                    <p v-if="row.status" class="text-sm font-semibold" :class="row.isNow ? 'text-signal' : 'text-white/70'">
                        {{ row.status }}
                    </p>
                </div>
                <p class="text-right text-2xl font-bold tabular-nums tracking-tight text-signal sm:text-3xl">
                    <template v-for="(t, j) in row.times" :key="t">
                        <span v-if="j" class="text-white/40"> · </span>{{ t }}
                    </template>
                </p>
            </li>
        </ol>
        <p v-else class="px-6 py-8 text-lg text-white/75 sm:px-8">
            Service times will be posted here soon.
        </p>

        <div v-if="$slots.default" class="border-t border-board-line px-6 py-6 sm:px-8 lg:pb-10">
            <slot />
        </div>
    </div>
</template>

<style scoped>
/* One authored moment: the rows flip down into place like split-flap
   displays, in order, once. Ease-out from a nearly-visible start. */
@media (prefers-reduced-motion: no-preference) {
    .is-flipping .board-row {
        animation: flap 520ms cubic-bezier(0.16, 1, 0.3, 1) both;
        transform-origin: top center;
    }
}
@keyframes flap {
    from { opacity: 0.2; transform: perspective(600px) rotateX(-70deg); }
    to   { opacity: 1;   transform: perspective(600px) rotateX(0deg); }
}
</style>
