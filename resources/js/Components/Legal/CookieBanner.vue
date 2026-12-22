<script setup lang="ts">
import { computed, nextTick, onMounted, ref, watch } from 'vue'
import { Link } from '@inertiajs/vue3'
import { useChurch } from '@/composables/useChurch'
import { analyticsIds, applyAnalytics, useConsent } from '@/composables/useConsent'

/**
 * The cookie choice. It appears on its own only when this church has analytics
 * set up: a site that sets only the cookies it needs to work does not have to
 * ask. "Cookie settings" in the footer opens it at any time to change a choice.
 *
 * Refusing is exactly as easy as accepting: same size, same style, same row.
 */
const { church } = useChurch()
const { choice, settingsOpen, closeSettings, save } = useConsent()

const ids = computed(() => analyticsIds(church.value.seo))
const hasAnalytics = computed(() => !!(ids.value.ga || ids.value.clarity))
const toolNames = computed(() =>
    [ids.value.ga && 'Google Analytics', ids.value.clarity && 'Microsoft Clarity'].filter(Boolean).join(' and '),
)

const open = computed(() => settingsOpen.value || (hasAnalytics.value && choice.value.analytics === null))

// The "choose" view: one switch per purpose.
const choosing   = ref(false)
const analyticsOn = ref(false)
const mediaOn     = ref(false)

const heading = ref<HTMLElement | null>(null)

watch(settingsOpen, async (isOpen) => {
    if (!isOpen) return
    choosing.value    = true
    analyticsOn.value = choice.value.analytics === true
    mediaOn.value     = choice.value.media
    await nextTick()
    heading.value?.focus()
})

function accept() {
    save({ analytics: true, media: choice.value.media })
}
function reject() {
    save({ analytics: false, media: choice.value.media })
}
function saveChoices() {
    save({ analytics: hasAnalytics.value ? analyticsOn.value : choice.value.analytics, media: mediaOn.value })
    choosing.value = false
}
function startChoosing() {
    analyticsOn.value = choice.value.analytics === true
    mediaOn.value     = choice.value.media
    choosing.value    = true
}
function dismiss() {
    // Closing the settings view changes nothing. The first-visit banner has no
    // close button on purpose: closing would leave the question unanswered.
    choosing.value = false
    closeSettings()
}

onMounted(() => applyAnalytics(church.value.seo))
watch(() => choice.value.analytics, () => applyAnalytics(church.value.seo))

const btn = 'inline-flex flex-1 items-center justify-center min-h-11 px-4 rounded-xl text-sm font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2'
</script>

<template>
    <Transition
        enter-active-class="transition duration-200 ease-out"
        enter-from-class="opacity-0 translate-y-2"
        leave-active-class="transition duration-150 ease-in"
        leave-to-class="opacity-0"
    >
        <section
            v-if="open"
            role="region"
            aria-labelledby="cookie-banner-title"
            class="fixed inset-x-3 bottom-3 z-[60] sm:inset-x-auto sm:left-5 sm:bottom-5 sm:w-[26rem] bg-white text-neutral-700 border border-neutral-200 rounded-2xl shadow-xl p-5"
            @keydown.esc="settingsOpen && dismiss()"
        >
            <h2
                id="cookie-banner-title"
                ref="heading"
                tabindex="-1"
                class="text-base font-semibold text-neutral-900 focus:outline-none"
            >
                Cookies on this site
            </h2>

            <p class="mt-2 text-sm leading-relaxed">
                <template v-if="hasAnalytics">
                    We use the cookies this site needs to work. With your permission we also use
                    {{ toolNames }} to see how the site is used, so we can improve it.
                </template>
                <template v-else>
                    This site sets only the cookies it needs to work. You can choose whether
                    videos from YouTube or Vimeo play without asking first.
                </template>
                <Link href="/cookies" class="font-medium text-brand-700 underline underline-offset-2 hover:text-brand-800">Cookie policy</Link>
            </p>

            <!-- Per-purpose switches -->
            <fieldset v-if="choosing" class="mt-4 space-y-3">
                <legend class="sr-only">Choose which cookies to allow</legend>
                <label class="flex items-start gap-3 text-sm">
                    <input type="checkbox" checked disabled class="mt-0.5 h-4 w-4 rounded border-neutral-300" />
                    <span><span class="font-medium text-neutral-900">Needed to work</span><br>
                        <span class="text-neutral-500">Signing in and keeping forms secure. Always on.</span></span>
                </label>
                <label v-if="hasAnalytics" class="flex items-start gap-3 text-sm cursor-pointer">
                    <input v-model="analyticsOn" type="checkbox" class="mt-0.5 h-4 w-4 rounded border-neutral-300 text-brand-600 focus:ring-brand-500" />
                    <span><span class="font-medium text-neutral-900">Analytics</span><br>
                        <span class="text-neutral-500">{{ toolNames }}: how visitors use the site.</span></span>
                </label>
                <label class="flex items-start gap-3 text-sm cursor-pointer">
                    <input v-model="mediaOn" type="checkbox" class="mt-0.5 h-4 w-4 rounded border-neutral-300 text-brand-600 focus:ring-brand-500" />
                    <span><span class="font-medium text-neutral-900">External videos</span><br>
                        <span class="text-neutral-500">Play YouTube and Vimeo videos without asking each time. These services may set their own cookies.</span></span>
                </label>
            </fieldset>

            <div class="mt-4 flex flex-wrap gap-2">
                <template v-if="choosing">
                    <button type="button" :class="[btn, 'bg-brand-600 text-white hover:bg-brand-700']" @click="saveChoices">
                        Save choices
                    </button>
                    <button v-if="settingsOpen" type="button" :class="[btn, 'border border-neutral-200 bg-white text-neutral-700 hover:bg-neutral-50']" @click="dismiss">
                        Cancel
                    </button>
                </template>
                <template v-else>
                    <button type="button" :class="[btn, 'bg-brand-600 text-white hover:bg-brand-700']" @click="reject">
                        Reject analytics
                    </button>
                    <button type="button" :class="[btn, 'bg-brand-600 text-white hover:bg-brand-700']" @click="accept">
                        Accept analytics
                    </button>
                    <button type="button" class="w-full min-h-11 text-sm font-medium text-neutral-600 underline underline-offset-2 hover:text-neutral-900" @click="startChoosing">
                        Choose for yourself
                    </button>
                </template>
            </div>
        </section>
    </Transition>
</template>
