<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import DashboardLayout from '@/Layouts/DashboardLayout.vue'
import {
    Building2, Palette, Share2,
    Globe, Clock, Video, Heart, LayoutGrid,
    Mail, UserPlus, Layers, Bell,
    KeyRound, HardDrive, Lock, TrendingUp,
    Plug, SlidersHorizontal, Users,
} from 'lucide-vue-next'

// Each settings page passes its own key so the sidebar knows which item is active.
const props = defineProps<{ section: string }>()

// ── Unsaved changes ──────────────────────────────────────────────────────────
// Any edit inside a settings form marks the page dirty. Leaving it (another
// page, or closing the tab) then asks first; saving (any non-GET visit that
// succeeds) clears it. Settings forms are long, so this protects a volunteer
// who scrolled away from the Save button.
const dirty = ref(false)
function markDirty(e: Event) {
    if ((e.target as HTMLElement | null)?.closest('form')) dirty.value = true
}

const LEAVE_PROMPT = 'You have unsaved changes on this page. Leave without saving?'
let stopBefore: (() => void) | null = null
let stopSuccess: (() => void) | null = null

function onBeforeUnload(e: BeforeUnloadEvent) {
    if (!dirty.value) return
    e.preventDefault()
    e.returnValue = ''
}

onMounted(() => {
    stopBefore = router.on('before', (event) => {
        const visit = event.detail.visit
        // Saving is a POST/PUT/DELETE; only leaving (a GET) needs the prompt.
        if (dirty.value && visit.method === 'get' && !window.confirm(LEAVE_PROMPT)) {
            event.preventDefault()
        }
    })
    stopSuccess = router.on('success', (event) => {
        if ((event.detail.page as any)?.url) dirty.value = false
    })
    window.addEventListener('beforeunload', onBeforeUnload)
})
onUnmounted(() => {
    stopBefore?.()
    stopSuccess?.()
    window.removeEventListener('beforeunload', onBeforeUnload)
})

interface NavItem {
    key: string
    label: string
    href: string
    icon: any
}
interface NavGroup {
    label: string
    items: NavItem[]
}

/**
 * Website content the team edits week to week (homepage, about page, service
 * times, livestream). These pages show a short "Website" menu of their own;
 * everything else is platform settings under one name, "Settings".
 */
const websiteGroup: NavGroup = {
    label: 'Website',
    items: [
        { key: 'homepage',      label: 'Homepage',         href: '/dashboard/settings/homepage',      icon: LayoutGrid },
        { key: 'about-content', label: 'About page',       href: '/dashboard/settings/about-content', icon: Users },
        { key: 'services',      label: 'Service times',    href: '/dashboard/settings/services',      icon: Clock },
        { key: 'livestream',    label: 'Livestream',       href: '/dashboard/settings/livestream',    icon: Video },
        { key: 'website',       label: 'Website settings', href: '/dashboard/settings/website',       icon: Globe },
    ],
}

const settingsGroups: NavGroup[] = [
    {
        label: 'Church Identity',
        items: [
            { key: 'profile',  label: 'Church Profile', href: '/dashboard/settings/profile',  icon: Building2 },
            { key: 'branding', label: 'Branding',        href: '/dashboard/settings/branding', icon: Palette },
            { key: 'social',   label: 'Social Media',    href: '/dashboard/settings/social',   icon: Share2 },
        ],
    },
    {
        label: 'Operations',
        items: [
            { key: 'communication', label: 'Communication',       href: '/dashboard/settings/communication', icon: Mail },
            { key: 'membership',    label: 'Membership',          href: '/dashboard/settings/membership',    icon: UserPlus },
            { key: 'donations',     label: 'Donations',           href: '/dashboard/settings/donations',     icon: Heart },
            { key: 'depts',         label: 'Department settings', href: '/dashboard/settings/depts',         icon: Layers },
            { key: 'notifications', label: 'Notifications',       href: '/dashboard/settings/notifications', icon: Bell },
        ],
    },
    {
        label: 'Platform',
        items: [
            { key: 'roles',        label: 'Roles & Permissions', href: '/dashboard/settings/roles',        icon: KeyRound },
            { key: 'media',        label: 'Media settings',      href: '/dashboard/settings/media',        icon: HardDrive },
            { key: 'security',     label: 'Security',            href: '/dashboard/settings/security',     icon: Lock },
            { key: 'seo',          label: 'SEO & Analytics',     href: '/dashboard/settings/seo',          icon: TrendingUp },
            { key: 'integrations', label: 'Integrations',        href: '/dashboard/settings/integrations', icon: Plug },
            { key: 'advanced',     label: 'Advanced',            href: '/dashboard/settings/advanced',     icon: SlidersHorizontal },
        ],
    },
]

const isWebsite = computed(() => websiteGroup.items.some(i => i.key === props.section))
const groups    = computed(() => (isWebsite.value ? [websiteGroup] : settingsGroups))
const area      = computed(() => (isWebsite.value
    ? { label: 'Website',  href: '/dashboard/settings/homepage' }
    : { label: 'Settings', href: '/dashboard/settings' }))

const current     = computed(() => [websiteGroup, ...settingsGroups].flatMap(g => g.items).find(i => i.key === props.section))
const breadcrumbs = computed(() => [
    { label: 'Dashboard', href: '/dashboard' },
    { label: area.value.label, href: area.value.href },
    ...(current.value ? [{ label: current.value.label }] : []),
])
</script>

<template>
    <DashboardLayout
        :title="current ? `${current.label} — ${area.label}` : area.label"
        :breadcrumbs="breadcrumbs"
    >
        <!-- ── Settings tab navigation — shows on all screen sizes ─────────────── -->
        <!-- Underline-style tabs with horizontal scroll for many items across groups -->
        <div class="overflow-x-auto scrollbar-none -mx-4 lg:-mx-6 px-4 lg:px-6 mb-6">
            <div class="flex border-b border-neutral-100 w-max min-w-full">
                <template v-for="(group, gi) in groups" :key="group.label">
                    <!-- Group separator (except before first group) -->
                    <div
                        v-if="gi > 0"
                        class="w-px bg-neutral-100 my-2 mx-1 shrink-0"
                    />
                    <Link
                        v-for="item in group.items"
                        :key="item.key"
                        :href="item.href"
                        :aria-current="item.key === section ? 'page' : undefined"
                        :class="[
                            'flex items-center gap-1.5 px-3 py-2.5 text-sm font-medium whitespace-nowrap border-b-2 -mb-px transition-all duration-150 shrink-0',
                            item.key === section
                                ? 'border-brand-600 text-brand-700'
                                : 'border-transparent text-neutral-500 hover:text-neutral-800 hover:border-neutral-200',
                        ]"
                    >
                        <component :is="item.icon" class="w-3.5 h-3.5 shrink-0" />
                        <span class="hidden sm:inline">{{ item.label }}</span>
                        <span class="sm:hidden">{{ item.label.split(' ')[0] }}</span>
                    </Link>
                </template>
            </div>
        </div>

        <!-- ── Page content ─────────────────────────────────────────────────────── -->
        <div class="settings-content" @input="markDirty" @change="markDirty">
            <slot />
        </div>
    </DashboardLayout>
</template>

<style>
/*
 * Every settings page ends its form with a row holding the Save button. Pin
 * that row to the bottom of the screen while the form scrolls, so Save is
 * always in reach (the Homepage form is ~2,900px long).
 */
.settings-content form > :last-child:has([type="submit"]) {
    position: sticky;
    /* The scrolling area already ends above the phone tab bar. */
    bottom: 0.75rem;
    z-index: 10;
    margin-top: 1.5rem;
    padding: 0.75rem 1rem;
    border: 1px solid var(--color-neutral-200);
    border-radius: 0.75rem;
    background: rgb(255 255 255 / 0.96);
    box-shadow: 0 8px 24px -12px rgb(0 0 0 / 0.18);
}
@media (min-width: 1024px) {
    .settings-content form > :last-child:has([type="submit"]) {
        bottom: 1rem;
    }
}
</style>
