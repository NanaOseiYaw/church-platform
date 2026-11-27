<script setup lang="ts">
/**
 * Section heading in the wayfinding grammar: a square pictogram tile leading
 * the heading, like the symbol on a station sign, with an optional link at
 * the far end ("All events →"). `tone` matches the band it sits on.
 */
import type { Component } from 'vue'
import { Link } from '@inertiajs/vue3'
import { ArrowRight } from 'lucide-vue-next'

withDefaults(defineProps<{
    icon: Component
    title: string
    href?: string
    linkLabel?: string
    tone?: 'light' | 'dark'
    level?: 'h2' | 'h3'
}>(), { tone: 'light', level: 'h2' })
</script>

<template>
    <div class="mb-10 flex flex-wrap items-end justify-between gap-x-6 gap-y-4 md:mb-12">
        <div class="flex items-center gap-4">
            <span
                class="inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-md md:h-14 md:w-14"
                :class="tone === 'dark' ? 'bg-white text-brand-700' : 'bg-brand-600 text-white'"
                aria-hidden="true"
            >
                <component :is="icon" class="h-6 w-6 md:h-7 md:w-7" stroke-width="2.25" />
            </span>
            <component
                :is="level"
                class="font-display text-3xl leading-none md:text-5xl"
                :class="tone === 'dark' ? 'text-white' : 'text-neutral-900'"
            >{{ title }}</component>
        </div>
        <Link
            v-if="href"
            :href="href"
            class="group inline-flex items-center gap-2 text-base font-bold underline-offset-4 hover:underline focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4"
            :class="tone === 'dark' ? 'text-signal focus-visible:outline-signal' : 'text-brand-700 focus-visible:outline-brand-600'"
        >
            {{ linkLabel }}
            <ArrowRight class="h-4 w-4 transition-transform group-hover:translate-x-0.5" aria-hidden="true" />
        </Link>
    </div>
</template>
