<script setup lang="ts">
/**
 * One ministry's page (/ministries/{slug}). The ministry comes from the fixed
 * list in App\Support\Ministries. Its purpose is always shown; when and where
 * it meets, who leads it, a contact and a photo appear only once the church
 * has supplied them, so nothing on the page is a placeholder.
 */
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import PublicLayout from '@/Layouts/PublicLayout.vue'
import SectionWrapper from '@/Components/UI/SectionWrapper.vue'
import PageHero from '@/Components/UI/PageHero.vue'
import AppButton from '@/Components/UI/AppButton.vue'
import type { Ministry } from '@/types'
import { useChurch } from '@/composables/useChurch'
import { ArrowRight } from 'lucide-vue-next'

const props = defineProps<{ ministry: Ministry; others: Ministry[] }>()

const { church } = useChurch()

const details = computed(() => [
    { label: 'When and where', text: props.ministry.meets },
    { label: 'Led by',         text: props.ministry.leader },
    { label: 'Contact',        text: props.ministry.contact },
].filter(d => d.text))

// Opens the contact form with the subject filled in (the visitor can change it).
const askHref = computed(() => `/contact?subject=${encodeURIComponent(`About the ${props.ministry.name}`)}`)
</script>

<template>
    <PublicLayout :title="ministry.name" :description="`${ministry.name} at ${church.name}: ${ministry.summary}`">

        <PageHero
            :eyebrow="ministry.shortName ?? 'Ministry'"
            :title="ministry.name"
            :image="ministry.image ?? undefined"
        />

        <SectionWrapper bg="white">
            <div class="grid gap-12 lg:grid-cols-12 lg:gap-16">
                <div :class="ministry.image ? 'lg:col-span-7' : 'lg:col-span-8'">
                    <p class="font-display text-2xl leading-snug text-neutral-900 md:text-3xl text-balance">
                        {{ ministry.summary }}
                    </p>
                    <p class="mt-6 text-lg leading-relaxed text-neutral-600">
                        The {{ ministry.name }} is one of the five ministries found in every assembly of
                        The Church of Pentecost around the world, including ours.
                    </p>

                    <dl v-if="details.length" class="mt-10 divide-y divide-neutral-200 border-y border-neutral-200">
                        <div v-for="d in details" :key="d.label" class="py-4 sm:grid sm:grid-cols-[10rem_1fr] sm:gap-4">
                            <dt class="text-sm font-semibold text-neutral-900">{{ d.label }}</dt>
                            <dd class="mt-1 text-neutral-600 sm:mt-0">{{ d.text }}</dd>
                        </div>
                    </dl>

                    <div class="mt-10 flex flex-col gap-3 sm:flex-row">
                        <AppButton :href="askHref" size="lg" variant="primary">
                            Ask us about this ministry
                            <ArrowRight class="w-4 h-4" aria-hidden="true" />
                        </AppButton>
                        <!-- A plain link (full page load), so the homepage opens at the
                             visit section; an Inertia visit resets the scroll to the top. -->
                        <a
                            href="/#plan-your-visit"
                            class="inline-flex items-center justify-center gap-2 rounded-lg border border-neutral-200 bg-white px-7 py-3.5 text-base font-medium text-neutral-700 transition-all duration-200 hover:border-neutral-300 hover:bg-neutral-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2"
                        >
                            Plan your visit
                        </a>
                    </div>
                </div>

                <figure v-if="ministry.image" class="lg:col-span-5">
                    <img
                        :src="ministry.image"
                        :alt="ministry.name"
                        class="aspect-[4/5] w-full rounded-2xl object-cover"
                        loading="lazy"
                        decoding="async"
                    />
                </figure>
            </div>
        </SectionWrapper>

        <!-- The other ministries, so a visitor can keep exploring. -->
        <SectionWrapper bg="surface" size="sm">
            <h2 class="text-xs font-semibold tracking-[0.2em] uppercase text-brand-600 mb-6">Other ministries</h2>
            <ul class="grid gap-px overflow-hidden rounded-xl border border-neutral-200 bg-neutral-200 sm:grid-cols-2">
                <li v-for="m in others" :key="m.slug" class="bg-white">
                    <Link
                        :href="m.href"
                        class="group flex h-full items-center justify-between gap-4 p-5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-brand-500"
                    >
                        <span class="min-w-0">
                            <span class="block font-semibold text-neutral-900 group-hover:text-brand-700">{{ m.name }}</span>
                            <span class="mt-1 block text-sm text-neutral-600 line-clamp-2">{{ m.summary }}</span>
                        </span>
                        <ArrowRight class="h-5 w-5 shrink-0 text-neutral-400 transition-transform duration-200 group-hover:translate-x-1 group-hover:text-brand-700" aria-hidden="true" />
                    </Link>
                </li>
            </ul>
            <div class="mt-6">
                <Link href="/ministries" class="inline-flex items-center gap-1.5 py-2 font-semibold text-brand-700 hover:text-brand-800">
                    All ministries <ArrowRight class="w-4 h-4" aria-hidden="true" />
                </Link>
            </div>
        </SectionWrapper>
    </PublicLayout>
</template>
