<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import { ArrowRight } from 'lucide-vue-next'

/**
 * One header for every content section: label, heading, optional intro, and an
 * optional "view all" link that sits on the heading's baseline on wider screens
 * and drops beneath it on phones. Keeping the link here means each section
 * points onward the same way instead of each inventing its own button.
 */
withDefaults(defineProps<{
    eyebrow?: string
    title: string
    subtitle?: string
    centered?: boolean
    href?: string
    linkLabel?: string
    /** Opens the link in a new tab (e.g. Instagram) instead of an Inertia visit. */
    external?: boolean
    /** Link always below the text, for headers that sit in a side column. */
    stacked?: boolean
}>(), {
    centered: false,
    external: false,
    stacked: false,
})
</script>

<template>
    <div
        :class="[
            'mb-10 md:mb-14',
            centered
                ? 'text-center mx-auto max-w-2xl'
                : stacked
                    ? 'flex flex-col gap-5'
                    : 'flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between sm:gap-10',
        ]"
    >
        <div class="max-w-2xl">
            <p v-if="eyebrow" class="text-xs font-semibold tracking-[0.2em] uppercase text-brand-600 mb-3">
                {{ eyebrow }}
            </p>
            <h2 class="text-3xl md:text-4xl font-display text-neutral-900 leading-tight text-balance">
                {{ title }}
            </h2>
            <p v-if="subtitle" class="mt-4 text-lg text-neutral-600 leading-relaxed">
                {{ subtitle }}
            </p>
        </div>

        <template v-if="href && linkLabel && !centered">
            <a
                v-if="external"
                :href="href"
                target="_blank"
                rel="noopener noreferrer"
                class="group inline-flex shrink-0 items-center gap-1.5 self-start py-2 font-semibold text-brand-700 hover:text-brand-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 rounded-sm"
                :class="stacked ? '' : 'sm:self-auto'"
            >
                <slot name="icon" />
                {{ linkLabel }}
                <ArrowRight class="w-4 h-4 transition-transform duration-200 group-hover:translate-x-0.5" aria-hidden="true" />
            </a>
            <Link
                v-else
                :href="href"
                class="group inline-flex shrink-0 items-center gap-1.5 self-start py-2 font-semibold text-brand-700 hover:text-brand-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 rounded-sm"
                :class="stacked ? '' : 'sm:self-auto'"
            >
                {{ linkLabel }}
                <ArrowRight class="w-4 h-4 transition-transform duration-200 group-hover:translate-x-0.5" aria-hidden="true" />
            </Link>
        </template>
    </div>
</template>
