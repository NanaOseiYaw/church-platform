<script setup lang="ts">
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import PublicLayout from '@/Layouts/PublicLayout.vue'
import PageHero from '@/Components/UI/PageHero.vue'
import SectionWrapper from '@/Components/UI/SectionWrapper.vue'

/**
 * Shared frame for the privacy, cookie, terms and giving pages: the page
 * header, a "last updated" line, links between the four pages, and reading
 * styles for the text in the default slot.
 */
const props = defineProps<{
    title: string
    subtitle: string
    /** ISO date (YYYY-MM-DD) the wording last changed. */
    updated: string
}>()

const updatedLabel = computed(() =>
    new Date(`${props.updated}T12:00:00`).toLocaleDateString('en-GB', { day: 'numeric', month: 'long', year: 'numeric' }),
)

const pages = [
    { label: 'Privacy policy', href: '/privacy' },
    { label: 'Cookie policy',  href: '/cookies' },
    { label: 'Terms of use',   href: '/terms' },
    { label: 'Giving terms',   href: '/giving-terms' },
]
const current = typeof window !== 'undefined' ? window.location.pathname : ''
</script>

<template>
    <PublicLayout :title="title" :description="subtitle">
        <PageHero eyebrow="Legal" :title="title" :subtitle="subtitle" size="sm" />

        <SectionWrapper bg="white">
            <div class="mx-auto max-w-3xl">
                <nav aria-label="Legal pages" class="mb-10 flex flex-wrap gap-2">
                    <Link
                        v-for="p in pages"
                        :key="p.href"
                        :href="p.href"
                        :aria-current="current === p.href ? 'page' : undefined"
                        :class="[
                            'inline-flex min-h-11 items-center rounded-full border px-4 text-sm font-medium transition-colors',
                            current === p.href
                                ? 'border-brand-600 bg-brand-600 text-white'
                                : 'border-neutral-200 text-neutral-700 hover:border-neutral-300 hover:bg-neutral-50',
                        ]"
                    >
                        {{ p.label }}
                    </Link>
                </nav>

                <p class="text-sm text-neutral-500">Last updated: <time :datetime="updated">{{ updatedLabel }}</time></p>

                <div class="legal-text mt-6">
                    <slot />
                </div>
            </div>
        </SectionWrapper>
    </PublicLayout>
</template>

<style scoped>
.legal-text { color: var(--color-neutral-700); font-size: 1rem; line-height: 1.7; }
.legal-text :deep(h2) {
    margin-top: 2.5rem; margin-bottom: 0.75rem;
    font-size: 1.25rem; font-weight: 600; line-height: 1.3;
    color: var(--color-neutral-900);
    scroll-margin-top: 6rem;
}
.legal-text :deep(h3) {
    margin-top: 1.5rem; margin-bottom: 0.5rem;
    font-size: 1.0625rem; font-weight: 600;
    color: var(--color-neutral-900);
}
.legal-text :deep(p)      { margin-bottom: 1rem; max-width: 70ch; }
.legal-text :deep(ul)     { margin-bottom: 1rem; padding-left: 1.25rem; list-style-type: disc; max-width: 70ch; }
.legal-text :deep(li)     { margin-bottom: 0.375rem; }
.legal-text :deep(strong) { font-weight: 600; color: var(--color-neutral-900); }
.legal-text :deep(a)      { color: var(--color-brand-700); text-decoration: underline; text-underline-offset: 2px; }
.legal-text :deep(a:hover){ color: var(--color-brand-800); }
.legal-text :deep(table)  { width: 100%; margin-bottom: 1.25rem; border-collapse: collapse; font-size: 0.9375rem; }
.legal-text :deep(th),
.legal-text :deep(td)     { padding: 0.625rem 0.75rem 0.625rem 0; border-bottom: 1px solid var(--color-neutral-100); text-align: left; vertical-align: top; }
.legal-text :deep(th)     { font-weight: 600; color: var(--color-neutral-900); }
.legal-text :deep(code)   { font-size: 0.875em; background: var(--color-neutral-50); padding: 0.1em 0.35em; border-radius: 0.25rem; }
</style>
