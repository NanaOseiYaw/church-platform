<script setup lang="ts">
import { computed, ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import { Play } from 'lucide-vue-next'
import { useConsent } from '@/composables/useConsent'

/**
 * A YouTube / Vimeo / other player that loads only when the visitor asks.
 *
 * Opening an embedded player contacts the provider straight away: it sees the
 * visitor's IP address and may set cookies. So until the visitor presses play
 * (or chose "always play videos" before), nothing is loaded from the provider,
 * not even the thumbnail.
 *
 * Fills its parent: place it inside a positioned, sized box (e.g. 16:9).
 */
const props = defineProps<{
    src: string
    title: string
    /** Extra iframe `allow` features. */
    allow?: string
}>()

const { choice, allowMedia } = useConsent()

const clicked = ref(false)
const remember = ref(false)

const provider = computed(() => {
    try {
        const host = new URL(props.src).hostname
        if (/youtube(-nocookie)?\.com$|youtu\.be$/.test(host)) return 'YouTube'
        if (/vimeo\.com$/.test(host)) return 'Vimeo'
        return host.replace(/^www\./, '')
    } catch {
        return 'another website'
    }
})

/**
 * Plain YouTube video embeds are switched to youtube-nocookie.com, which sets
 * no tracking cookies until the video plays. Other forms (such as
 * live_stream?channel=…) are left as they are, so they keep working.
 */
const playerSrc = computed(() => {
    let url = props.src.replace(
        /^https:\/\/(www\.)?youtube\.com\/embed\/([A-Za-z0-9_-]{11})(?=[?#]|$)/,
        'https://www.youtube-nocookie.com/embed/$2',
    )
    // Pressing our play button should start the video without a second click.
    if (clicked.value) url += (url.includes('?') ? '&' : '?') + 'autoplay=1'
    return url
})

const showPlayer = computed(() => clicked.value || choice.value.media)

function play() {
    if (remember.value) allowMedia()
    clicked.value = true
}
</script>

<template>
    <iframe
        v-if="showPlayer"
        :src="playerSrc"
        :title="title"
        class="absolute inset-0 w-full h-full"
        frameborder="0"
        :allow="allow ?? 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share; fullscreen'"
        allowfullscreen
        referrerpolicy="strict-origin-when-cross-origin"
    />

    <div
        v-else
        class="absolute inset-0 flex flex-col items-center justify-center gap-3 overflow-y-auto bg-neutral-900 p-4 text-center text-white"
    >
        <button
            type="button"
            class="inline-flex items-center gap-2 rounded-full bg-white px-5 min-h-11 text-sm font-semibold text-neutral-900 shadow-lg transition-colors hover:bg-brand-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-neutral-900"
            :aria-label="`Play video: ${title}`"
            @click="play"
        >
            <Play class="h-4 w-4 fill-current" aria-hidden="true" />
            Play video
        </button>
        <p class="max-w-sm text-xs leading-relaxed text-neutral-300">
            This video is hosted by {{ provider }}. Playing it connects to {{ provider }},
            which can see your IP address and may set cookies.
            <Link href="/cookies" class="underline underline-offset-2 hover:text-white">Cookie policy</Link>
        </p>
        <label class="inline-flex items-center gap-2 text-xs text-neutral-300 cursor-pointer">
            <input v-model="remember" type="checkbox" class="h-4 w-4 rounded border-neutral-500 bg-neutral-800 text-brand-500 focus:ring-brand-400" />
            Always play videos without asking
        </label>
    </div>
</template>
