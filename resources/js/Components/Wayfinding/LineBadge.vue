<script setup lang="ts">
/**
 * A transit "line" badge: the letter or number that indexes a service,
 * a stop or a ministry across the site, the way a metro line letter does.
 * Square-cornered like a sign tile; `tone` picks the ground it sits on.
 */
withDefaults(defineProps<{
    label: string
    tone?: 'sign' | 'board' | 'light' | 'signal'
    size?: 'sm' | 'md' | 'lg'
}>(), { tone: 'sign', size: 'md' })

const tones = {
    sign:   'bg-white text-brand-700',
    board:  'bg-brand-600 text-white',
    light:  'bg-brand-600 text-white',
    signal: 'bg-signal text-board',
}
const sizes = {
    sm: 'h-7 min-w-7 text-sm',
    md: 'h-10 min-w-10 text-lg',
    lg: 'h-14 min-w-14 text-2xl',
}
</script>

<template>
    <span
        class="inline-flex shrink-0 items-center justify-center rounded-md px-1.5 font-bold leading-none tabular-nums"
        :class="[tones[tone], sizes[size]]"
    >{{ label }}</span>
</template>
