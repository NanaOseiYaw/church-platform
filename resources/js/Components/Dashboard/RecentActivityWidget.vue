<script setup lang="ts">
/**
 * Recent activity on the dashboard home, written as plain sentences
 * ("James updated the homepage settings") rather than audit codes
 * ("Settings › Homepage › Updated"). Sign-ins and sign-outs are left out by
 * the controller; the full record, including those, is in the Audit Log.
 */
import { Link } from '@inertiajs/vue3'
import { ArrowRight, History } from 'lucide-vue-next'
import { sermonHeadline } from '@/composables/useSermonTitle'

interface ActivityEntry {
    id: number
    action: string
    target_name: string | null
    created_at: string
    actor: { id: number; name: string; avatar: string | null } | null
}

defineProps<{ activities: ActivityEntry[] }>()

/** Last word of the action code → past-tense verb as people say it. */
const VERBS: Record<string, string> = {
    created: 'created', updated: 'updated', deleted: 'deleted',
    published: 'published', unpublished: 'unpublished',
    pinned: 'pinned', unpinned: 'unpinned',
    added: 'added', removed: 'removed', opened: 'opened', closed: 'closed',
    marked: 'marked', sent: 'sent', queued: 'queued a send of', scheduled: 'scheduled',
    drafted: 'drafted', changed: 'changed', cancelled: 'cancelled',
}

/** What the action was about, for codes whose plain reading is unclear. */
const SUBJECTS: Record<string, string> = {
    'sermon.channel':     'the YouTube channel link',
    'gallery.image':      'a gallery photo',
    'department.member':  'a department member',
    'attendance.session': 'an attendance session',
    'attendance.bulk':    'attendance for several people',
    'event.rsvp':         'an RSVP',
    'auth.password':      'their password',
}

function subjectFor(parts: string[]): string {
    const key = parts.join('.')
    if (SUBJECTS[key]) return SUBJECTS[key]
    // settings.homepage → "the homepage settings"
    if (parts[0] === 'settings' && parts.length > 1) {
        return `the ${parts.slice(1).join(' ').replace(/[-_]/g, ' ')} settings`
    }
    const noun = parts.join(' ').replace(/[-_]/g, ' ')
    return /^[aeiou]/i.test(noun) ? `an ${noun}` : `a ${noun}`
}

function sentence(entry: ActivityEntry): string {
    // Some codes join noun and verb with "_" (communication.broadcast_sent).
    const parts = entry.action.split('.').flatMap((p, i, all) =>
        i === all.length - 1 && p.includes('_') && VERBS[p.split('_').pop()!] ? p.split('_') : [p],
    )
    const verb = VERBS[parts[parts.length - 1]]
    const who  = entry.actor?.name ?? 'Someone'

    // Unknown code: still readable, never a raw dotted string.
    if (!verb) return `${who}: ${entry.action.replace(/[._]/g, ' ')}`
    return `${who} ${verb} ${subjectFor(parts.slice(0, -1))}`
}

/** Item names arrive as typed; YouTube titles carry "NAME || SUNDAY SERVICE || …". */
function target(entry: ActivityEntry): string | null {
    return entry.target_name ? sermonHeadline(entry.target_name) : null
}

const rtf = new Intl.RelativeTimeFormat('en', { numeric: 'auto' })
function timeAgo(iso: string): string {
    const secs = (new Date(iso).getTime() - Date.now()) / 1000
    const steps: [Intl.RelativeTimeFormatUnit, number][] = [
        ['year', 31536000], ['month', 2592000], ['week', 604800], ['day', 86400], ['hour', 3600], ['minute', 60],
    ]
    for (const [unit, size] of steps) {
        if (Math.abs(secs) >= size) return rtf.format(Math.round(secs / size), unit)
    }
    return 'just now'
}
</script>

<template>
    <section class="rounded-2xl border border-neutral-200 bg-white p-5" aria-labelledby="h-activity">
        <div class="mb-3 flex items-center justify-between">
            <h2 id="h-activity" class="flex items-center gap-2 text-sm font-semibold text-neutral-900">
                <History class="h-4 w-4 text-brand-600" aria-hidden="true" /> Recent activity
            </h2>
            <Link href="/dashboard/audit" class="inline-flex min-h-11 items-center gap-1 px-1 text-sm font-medium text-brand-700 hover:text-brand-800">
                Audit log <ArrowRight class="h-3.5 w-3.5" aria-hidden="true" />
            </Link>
        </div>

        <p v-if="activities.length === 0" class="py-4 text-center text-sm text-neutral-600">Nothing has changed recently.</p>

        <ul v-else class="divide-y divide-neutral-100">
            <li v-for="entry in activities" :key="entry.id" class="flex items-baseline justify-between gap-4 py-2.5">
                <p class="min-w-0 text-sm text-neutral-800">
                    {{ sentence(entry) }}<template v-if="target(entry)">: <span class="font-medium text-neutral-900">{{ target(entry) }}</span></template>
                </p>
                <time :datetime="entry.created_at" class="shrink-0 text-sm text-neutral-600">{{ timeAgo(entry.created_at) }}</time>
            </li>
        </ul>
    </section>
</template>
