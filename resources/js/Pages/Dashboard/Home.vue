<script setup lang="ts">
/**
 * Dashboard home: what the team opens it for each week.
 *
 *   1. This week — the next service, the last attendance (with how long ago it
 *      was) and the latest sermon. Each fact only for roles that can see it.
 *   2. Quick actions — the weekly jobs as buttons, only those this person may do.
 *   3. Events, my tasks and announcements — every row opens its item.
 *
 * The old row of totals (members, events, tasks, departments) is gone: nobody
 * acted on it, and its green "trend" arrows had no trend behind them.
 */
import DashboardLayout from '@/Layouts/DashboardLayout.vue'
import { useAuthStore } from '@/stores/useAuthStore'
import type { Event, Announcement, Task } from '@/types'
import {
    CalendarDays, Megaphone, CheckSquare, Clock, AlertCircle, ArrowRight,
    CalendarCheck2, PlayCircle, Church, CalendarPlus, PenSquare, LayoutTemplate, ClipboardCheck,
} from 'lucide-vue-next'
import RecentActivityWidget from '@/Components/Dashboard/RecentActivityWidget.vue'
import UpcomingAssignmentsWidget from '@/Components/Dashboard/UpcomingAssignmentsWidget.vue'
import { sermonHeadline } from '@/composables/useSermonTitle'
import { Link } from '@inertiajs/vue3'
import { computed } from 'vue'

interface ThisWeek {
    nextService: { day: string; times: string[]; date: string; label: string } | null
    lastAttendance: { id: number; title: string; date: string | null; ago: string | null; present: number; total: number } | null
    latestSermon: { id: number; title: string; date: string | null; ago: string | null } | null
    canSeeAttendance: boolean
    canSeeSermons: boolean
}

const props = defineProps<{
    upcomingEvents:      Event[]
    recentAnnouncements: Announcement[]
    myTasks:             Task[]
    thisWeek:            ThisWeek
    quickActions:        { key: string; label: string; href: string }[]
    recentActivity:      { id: number; action: string; target_name: string | null; created_at: string; actor: { id: number; name: string; avatar: string | null } | null }[]
    myUpcomingAssignments: {
        id: number
        status: string
        plan_title: string
        plan_status: string
        scheduled_at_formatted: string
        position: string | null
    }[]
}>()

const auth = useAuthStore()

function greeting() {
    const h = new Date().getHours()   // current time — intentional
    if (h < 12) return 'Good morning'
    if (h < 17) return 'Good afternoon'
    return 'Good evening'
}

const today = new Date().toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long' })

/** Strip HTML tags for plain-text previews (announcement body is rich HTML). */
function stripHtml(html: string): string {
    return html.replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').trim()
}

const priorityLabel: Record<string, string> = { urgent: 'Urgent', high: 'High', medium: 'Medium', low: 'Low' }
const priorityColors: Record<string, string> = {
    urgent: 'text-rose-700 bg-rose-50',
    high:   'text-orange-700 bg-orange-50',
    medium: 'text-neutral-700 bg-neutral-100',
    low:    'text-neutral-600 bg-neutral-100',
}

const actionIcons: Record<string, any> = {
    event: CalendarPlus, announcement: PenSquare, homepage: LayoutTemplate, attendance: ClipboardCheck,
}

const attendanceRate = computed(() => {
    const a = props.thisWeek.lastAttendance
    return a && a.total > 0 ? Math.round((a.present / a.total) * 100) : null
})

/** How many "This week" panels this person gets, to size the grid. */
const weekCols = computed(() =>
    1 + (props.thisWeek.canSeeAttendance ? 1 : 0) + (props.thisWeek.canSeeSermons ? 1 : 0),
)
</script>

<template>
    <DashboardLayout title="Dashboard">
        <!-- Greeting: who and when, as the page's heading. -->
        <header class="mb-6">
            <h1 class="text-2xl font-semibold text-neutral-900">
                {{ greeting() }}, {{ auth.user?.name?.split(' ')[0] }}
            </h1>
            <p class="mt-1 text-sm text-neutral-600">{{ today }}</p>
        </header>

        <!-- ── This week ─────────────────────────────────────────────────── -->
        <section aria-labelledby="this-week" class="mb-6">
            <h2 id="this-week" class="sr-only">This week</h2>
            <div
                class="grid gap-px overflow-hidden rounded-2xl border border-neutral-200 bg-neutral-200"
                :class="weekCols === 3 ? 'md:grid-cols-3' : weekCols === 2 ? 'md:grid-cols-2' : ''"
            >
                <!-- Next service -->
                <div class="bg-white p-5">
                    <p class="flex items-center gap-2 text-sm font-medium text-neutral-600">
                        <Church class="h-4 w-4 text-brand-600" aria-hidden="true" /> Next service
                    </p>
                    <template v-if="thisWeek.nextService">
                        <p class="mt-2 text-xl font-semibold text-neutral-900">
                            {{ thisWeek.nextService.day }} {{ thisWeek.nextService.times.join(' · ') }}
                        </p>
                        <p class="mt-0.5 text-sm text-neutral-600">
                            {{ thisWeek.nextService.label }} · {{ thisWeek.nextService.date }}
                        </p>
                    </template>
                    <p v-else class="mt-2 text-sm text-neutral-600">
                        No service times set yet.
                        <Link href="/dashboard/settings/services" class="font-medium text-brand-700 underline underline-offset-2 hover:text-brand-800">Add service times</Link>
                    </p>
                </div>

                <!-- Last attendance -->
                <Link
                    v-if="thisWeek.canSeeAttendance"
                    :href="thisWeek.lastAttendance ? `/dashboard/attendance/${thisWeek.lastAttendance.id}` : '/dashboard/attendance'"
                    class="group block bg-white p-5 transition-colors hover:bg-neutral-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-brand-500"
                >
                    <p class="flex items-center gap-2 text-sm font-medium text-neutral-600">
                        <CalendarCheck2 class="h-4 w-4 text-brand-600" aria-hidden="true" /> Last attendance
                    </p>
                    <template v-if="thisWeek.lastAttendance">
                        <p class="mt-2 text-xl font-semibold text-neutral-900">
                            {{ thisWeek.lastAttendance.present }} of {{ thisWeek.lastAttendance.total }} present
                            <span v-if="attendanceRate !== null" class="text-base font-medium text-neutral-600">({{ attendanceRate }}%)</span>
                        </p>
                        <p class="mt-0.5 truncate text-sm text-neutral-600">
                            {{ thisWeek.lastAttendance.title }} · {{ thisWeek.lastAttendance.date }}
                            <span class="text-neutral-500">({{ thisWeek.lastAttendance.ago }})</span>
                        </p>
                    </template>
                    <p v-else class="mt-2 text-sm text-neutral-600">No attendance recorded yet.</p>
                </Link>

                <!-- Latest sermon -->
                <Link
                    v-if="thisWeek.canSeeSermons"
                    href="/dashboard/sermons"
                    class="group block bg-white p-5 transition-colors hover:bg-neutral-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-brand-500"
                >
                    <p class="flex items-center gap-2 text-sm font-medium text-neutral-600">
                        <PlayCircle class="h-4 w-4 text-brand-600" aria-hidden="true" /> Latest sermon
                    </p>
                    <template v-if="thisWeek.latestSermon">
                        <p class="mt-2 truncate text-xl font-semibold text-neutral-900" :title="thisWeek.latestSermon.title">
                            {{ sermonHeadline(thisWeek.latestSermon.title) }}
                        </p>
                        <p class="mt-0.5 text-sm text-neutral-600">
                            {{ thisWeek.latestSermon.date }} <span class="text-neutral-500">({{ thisWeek.latestSermon.ago }})</span>
                        </p>
                    </template>
                    <p v-else class="mt-2 text-sm text-neutral-600">No sermons yet.</p>
                </Link>
            </div>
        </section>

        <!-- ── Quick actions: the weekly jobs ───────────────────────────────── -->
        <nav v-if="quickActions.length" aria-label="Quick actions" class="mb-8">
            <ul class="grid grid-cols-2 gap-3 sm:flex sm:flex-wrap">
                <li v-for="action in quickActions" :key="action.key">
                    <Link
                        :href="action.href"
                        class="flex h-full min-h-11 items-center gap-2 rounded-xl border border-neutral-200 bg-white px-4 py-2.5 text-sm font-medium text-neutral-800 transition-colors hover:border-brand-300 hover:bg-brand-50 hover:text-brand-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500"
                    >
                        <component :is="actionIcons[action.key] ?? ArrowRight" class="h-4 w-4 shrink-0 text-brand-600" aria-hidden="true" />
                        {{ action.label }}
                    </Link>
                </li>
            </ul>
        </nav>

        <!-- ── Events · My tasks · Announcements ─────────────────────────────── -->
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">

            <!-- Upcoming events -->
            <section class="rounded-2xl border border-neutral-200 bg-white p-5" aria-labelledby="h-events">
                <div class="mb-3 flex items-center justify-between">
                    <h2 id="h-events" class="flex items-center gap-2 text-sm font-semibold text-neutral-900">
                        <CalendarDays class="h-4 w-4 text-brand-600" aria-hidden="true" /> Upcoming events
                    </h2>
                    <Link href="/dashboard/events" class="inline-flex min-h-11 items-center gap-1 px-1 text-sm font-medium text-brand-700 hover:text-brand-800">
                        All <ArrowRight class="h-3.5 w-3.5" aria-hidden="true" />
                    </Link>
                </div>

                <ul v-if="upcomingEvents.length" class="space-y-1">
                    <li v-for="event in upcomingEvents" :key="event.id">
                        <Link
                            :href="`/dashboard/events/${event.id}`"
                            class="flex items-start gap-3 rounded-xl p-2.5 transition-colors hover:bg-neutral-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500"
                        >
                            <div class="flex h-11 w-11 shrink-0 flex-col items-center justify-center rounded-xl bg-brand-50" aria-hidden="true">
                                <span class="text-xs font-semibold uppercase leading-none text-brand-700">{{ event.start_month }}</span>
                                <span class="text-sm font-bold leading-none text-brand-700">{{ event.start_day }}</span>
                            </div>
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium text-neutral-900">{{ event.title }}</p>
                                <p class="mt-0.5 text-sm text-neutral-600">
                                    {{ event.start_time_formatted }}<span v-if="event.location"> · {{ event.location }}</span>
                                </p>
                            </div>
                        </Link>
                    </li>
                </ul>
                <div v-else class="py-6 text-center">
                    <p class="text-sm text-neutral-600">No upcoming events.</p>
                    <Link v-if="auth.can('events.create')" href="/dashboard/events/create" class="mt-2 inline-flex min-h-11 items-center gap-1 text-sm font-medium text-brand-700 hover:text-brand-800">
                        Add an event <ArrowRight class="h-3.5 w-3.5" aria-hidden="true" />
                    </Link>
                </div>
            </section>

            <!-- My tasks -->
            <section class="rounded-2xl border border-neutral-200 bg-white p-5" aria-labelledby="h-tasks">
                <div class="mb-3 flex items-center justify-between">
                    <h2 id="h-tasks" class="flex items-center gap-2 text-sm font-semibold text-neutral-900">
                        <CheckSquare class="h-4 w-4 text-brand-600" aria-hidden="true" /> My tasks
                    </h2>
                    <Link href="/dashboard/tasks" class="inline-flex min-h-11 items-center gap-1 px-1 text-sm font-medium text-brand-700 hover:text-brand-800">
                        All <ArrowRight class="h-3.5 w-3.5" aria-hidden="true" />
                    </Link>
                </div>

                <ul v-if="myTasks.length" class="space-y-1">
                    <li v-for="task in myTasks" :key="task.id">
                        <Link
                            :href="`/dashboard/tasks/${task.id}`"
                            class="flex items-center gap-3 rounded-xl p-2.5 transition-colors hover:bg-neutral-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500"
                        >
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium text-neutral-900">{{ task.title }}</p>
                                <div class="mt-1 flex items-center gap-2">
                                    <span :class="['rounded-md px-1.5 py-0.5 text-xs font-medium', priorityColors[task.priority] ?? priorityColors.low]">
                                        {{ priorityLabel[task.priority] ?? task.priority }}
                                    </span>
                                    <span v-if="task.due_at" class="flex items-center gap-1 text-sm" :class="task.is_overdue ? 'font-medium text-rose-700' : 'text-neutral-600'">
                                        <Clock class="h-3.5 w-3.5" aria-hidden="true" />
                                        {{ task.is_overdue ? 'Overdue · ' : 'Due ' }}{{ task.due_at_short }}
                                    </span>
                                </div>
                            </div>
                            <AlertCircle v-if="task.is_overdue" class="h-4 w-4 shrink-0 text-rose-600" aria-hidden="true" />
                        </Link>
                    </li>
                </ul>
                <p v-else class="py-6 text-center text-sm text-neutral-600">You're all caught up.</p>
            </section>

            <!-- Announcements -->
            <section class="rounded-2xl border border-neutral-200 bg-white p-5" aria-labelledby="h-ann">
                <div class="mb-3 flex items-center justify-between">
                    <h2 id="h-ann" class="flex items-center gap-2 text-sm font-semibold text-neutral-900">
                        <Megaphone class="h-4 w-4 text-brand-600" aria-hidden="true" /> Announcements
                    </h2>
                    <Link href="/dashboard/announcements" class="inline-flex min-h-11 items-center gap-1 px-1 text-sm font-medium text-brand-700 hover:text-brand-800">
                        All <ArrowRight class="h-3.5 w-3.5" aria-hidden="true" />
                    </Link>
                </div>

                <ul v-if="recentAnnouncements.length" class="space-y-1">
                    <li v-for="ann in recentAnnouncements" :key="ann.id">
                        <Link
                            :href="`/dashboard/announcements/${ann.id}`"
                            class="block rounded-xl p-2.5 transition-colors hover:bg-neutral-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500"
                        >
                            <div class="flex items-start gap-2">
                                <span v-if="ann.is_pinned" class="mt-0.5 shrink-0 rounded bg-brand-50 px-1.5 py-0.5 text-xs font-semibold text-brand-700">Pinned</span>
                                <p class="line-clamp-1 text-sm font-medium text-neutral-900">{{ ann.title }}</p>
                            </div>
                            <p class="mt-0.5 line-clamp-2 text-sm text-neutral-600">{{ stripHtml(ann.body) }}</p>
                            <p class="mt-1 text-xs text-neutral-500">{{ ann.date_label }}</p>
                        </Link>
                    </li>
                </ul>
                <div v-else class="py-6 text-center">
                    <p class="text-sm text-neutral-600">No announcements yet.</p>
                    <Link v-if="auth.can('announcements.create')" href="/dashboard/announcements/create" class="mt-2 inline-flex min-h-11 items-center gap-1 text-sm font-medium text-brand-700 hover:text-brand-800">
                        Post one <ArrowRight class="h-3.5 w-3.5" aria-hidden="true" />
                    </Link>
                </div>
            </section>
        </div>

        <!-- Upcoming assignments — shown to anyone who has some -->
        <UpcomingAssignmentsWidget
            v-if="myUpcomingAssignments.length > 0"
            :assignments="myUpcomingAssignments"
            class="mt-6"
        />

        <!-- Recent activity (audit.view only) -->
        <RecentActivityWidget
            v-if="auth.can('audit.view') && recentActivity !== undefined"
            :activities="recentActivity"
            class="mt-6"
        />
    </DashboardLayout>
</template>
