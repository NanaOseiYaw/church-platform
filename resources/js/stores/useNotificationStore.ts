import { defineStore } from 'pinia'
import { ref, computed } from 'vue'

export interface AppNotification {
    id: string
    type: 'success' | 'error' | 'warning' | 'info'
    title: string
    message?: string
    duration?: number  // ms, 0 = persistent
    link?: { label: string; href: string }  // opens in a new tab
}

export const useNotificationStore = defineStore('notifications', () => {
    const toasts = ref<AppNotification[]>([])

    function push(n: Omit<AppNotification, 'id'>) {
        // Same problem again (e.g. Save pressed three times offline): one toast, not a stack.
        toasts.value = toasts.value.filter(t => !(t.type === n.type && t.title === n.title && t.message === n.message))

        const id = crypto.randomUUID()
        // Errors stay longer: they have to be read, not just noticed.
        const duration = n.duration ?? (n.type === 'error' ? 10000 : 4000)
        toasts.value.push({ ...n, id, duration })

        if (duration !== 0) {
            setTimeout(() => dismiss(id), duration)
        }
    }

    function dismiss(id: string) {
        toasts.value = toasts.value.filter(t => t.id !== id)
    }

    function clear() { toasts.value = [] }

    // Convenience shorthands
    const success = (title: string, message?: string) => push({ type: 'success', title, message })
    const error   = (title: string, message?: string) => push({ type: 'error',   title, message })
    const warning = (title: string, message?: string) => push({ type: 'warning', title, message })
    const info    = (title: string, message?: string) => push({ type: 'info',    title, message })

    const hasToasts = computed(() => toasts.value.length > 0)

    return { toasts, hasToasts, push, dismiss, clear, success, error, warning, info }
})
