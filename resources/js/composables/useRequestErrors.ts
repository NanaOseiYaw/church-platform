import { onMounted, onUnmounted } from 'vue'
import { router } from '@inertiajs/vue3'
import { useNotificationStore } from '@/stores/useNotificationStore'

const SIGNED_OUT = 'You have been signed out'

/**
 * Failed requests, in plain words.
 *
 * Without this, Inertia shows the server's raw error page in an overlay, and a
 * dropped connection shows nothing at all. Here the page (and whatever was
 * typed into it) stays put and a message says what to do next.
 */
export function useRequestErrors() {
    const toast = useNotificationStore()
    let stops: (() => void)[] = []

    function show(status: number) {
        if (status === 419 || status === 401) {
            toast.push({
                type: 'error',
                title: SIGNED_OUT,
                message: 'What you typed is still here. Sign in again in a new tab, then come back and try again.',
                link: { label: 'Open the dashboard in a new tab', href: '/dashboard' },
                duration: 0,
            })
        } else if (status === 403) {
            toast.error('You do not have access to this', 'Ask an administrator if you think you should.')
        } else if (status === 404) {
            toast.error('This no longer exists', 'It may have been deleted. Refresh the page to see the latest list.')
        } else if (status === 413) {
            toast.error('This file is too large', 'Choose a smaller file and try again.')
        } else if (status === 429) {
            toast.error('Too many tries', 'Wait a minute, then try again.')
        } else if (status === 503) {
            toast.error('The site is being updated', 'Wait a minute, then try again.')
        } else {
            toast.error('Something went wrong', 'Your change may not have been saved. Try again in a moment.')
        }
    }

    onMounted(() => {
        stops = [
            // Signed in again: the notice has done its job.
            router.on('success', () => {
                toast.toasts.filter(t => t.title === SIGNED_OUT).forEach(t => toast.dismiss(t.id))
            }),
            router.on('invalid', (event) => {
                const status = event.detail.response.status
                if (status < 400) return
                event.preventDefault()
                show(status)
            }),
            router.on('exception', (event) => {
                // Only a request that never got an answer; code errors keep surfacing in the console.
                if ((event.detail.exception as { code?: string }).code !== 'ERR_NETWORK') return
                event.preventDefault()
                toast.error('No connection', 'Check your internet, then try again. What you typed is still here.')
            }),
        ]
    })
    onUnmounted(() => stops.forEach(stop => stop()))
}
