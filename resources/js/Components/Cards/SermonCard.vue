<script setup lang="ts">
import type { Sermon } from '@/types'
import { Play, BookOpen, Clock, User } from 'lucide-vue-next'
import { sermonHeadline } from '@/composables/useSermonTitle'

const props = withDefaults(defineProps<{
    sermon: Sermon
    /** The lead sermon on the homepage: larger title, room for the name to breathe. */
    featured?: boolean
}>(), { featured: false })

// sermon.date is pre-formatted by the controller — no new Date() needed.
const href = `/sermons/${props.sermon.slug ?? props.sermon.id}`
</script>

<template>
    <a
        :href="href"
        class="group block bg-white border border-neutral-100 rounded-2xl overflow-hidden hover:shadow-elevated hover:-translate-y-1 transition-all duration-300 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500"
    >
        <!-- Thumbnail — 16/9 cinematic -->
        <div class="relative aspect-video bg-neutral-950 overflow-hidden">
            <img
                v-if="sermon.thumbnail"
                :src="sermon.thumbnail"
                alt=""
                loading="lazy"
                decoding="async"
                class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-[1.03]"
            />
            <!-- No thumbnail: textured dark panel -->
            <div v-else class="absolute inset-0 bg-gradient-to-br from-neutral-800 to-neutral-950">
                <div class="absolute inset-0 opacity-5"
                    style="background-image: radial-gradient(circle at 1px 1px, rgba(255,255,255,0.4) 1px, transparent 0); background-size: 24px 24px;">
                </div>
            </div>

            <!-- Cinematic overlay gradient -->
            <div class="absolute inset-0 bg-gradient-to-t from-black/50 via-transparent to-transparent"></div>

            <!-- Play button — centered -->
            <div class="absolute inset-0 flex items-center justify-center" aria-hidden="true">
                <div :class="featured ? 'w-16 h-16 md:w-20 md:h-20' : 'w-14 h-14'" class="rounded-full bg-white/15 border border-white/25 backdrop-blur-sm flex items-center justify-center group-hover:bg-white/25 group-hover:scale-110 group-hover:border-white/40 transition-all duration-300">
                    <Play class="w-6 h-6 text-white fill-white ml-0.5" />
                </div>
            </div>

            <!-- Duration chip — bottom right -->
            <div v-if="sermon.duration" class="absolute bottom-3 right-3">
                <span class="inline-flex items-center gap-1.5 bg-black/55 backdrop-blur-sm text-white text-xs font-medium px-2.5 py-1 rounded-full">
                    <Clock class="w-3 h-3" aria-hidden="true" />
                    {{ sermon.duration }}
                </span>
            </div>
        </div>

        <!-- Content -->
        <div :class="featured ? 'p-6 md:p-7' : 'p-5'">
            <!-- Series label: only when the sermon belongs to one -->
            <div v-if="sermon.series" class="flex items-center gap-1.5 mb-2.5">
                <BookOpen class="w-3 h-3 text-neutral-400 shrink-0" aria-hidden="true" />
                <span class="text-xs text-neutral-500 font-medium truncate">{{ sermon.series }}</span>
            </div>

            <!-- Title: the sermon's name, not YouTube's whole livestream label -->
            <h3
                :class="featured ? 'font-display text-2xl md:text-3xl leading-tight mb-4 text-balance' : 'font-semibold text-base leading-snug mb-3'"
                class="text-neutral-900 group-hover:text-brand-600 transition-colors duration-200"
                :style="{ display: '-webkit-box', WebkitBoxOrient: 'vertical', overflow: 'hidden', WebkitLineClamp: featured ? 3 : 2 }"
                :title="sermon.title"
            >
                {{ sermonHeadline(sermon.title) }}
            </h3>

            <!-- Footer -->
            <div class="flex items-center justify-between gap-3 text-sm text-neutral-600 pt-3 border-t border-neutral-100">
                <div v-if="sermon.speaker" class="flex min-w-0 items-center gap-1.5">
                    <User class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                    <span class="font-medium text-neutral-600 truncate">{{ sermon.speaker }}</span>
                </div>
                <span class="shrink-0" :class="sermon.speaker ? 'ml-auto' : ''">{{ sermon.date }}</span>
            </div>
        </div>
    </a>
</template>
