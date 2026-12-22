<script setup lang="ts">
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import LegalPage from '@/Components/Legal/LegalPage.vue'
import { useConsent } from '@/composables/useConsent'

/**
 * Cookie policy. Lists every cookie the site itself sets, plus what outside
 * services set and when. The session cookie's name and lifetime come from the
 * server config, so they always match the live site.
 */
const props = defineProps<{
    updated: string
    services: { googleAnalytics: boolean; clarity: boolean; stripe: boolean; livestream: boolean }
    session: { cookie: string; minutes: number }
}>()

const { choice, openSettings } = useConsent()

const sessionLife = computed(() => {
    const m = props.session.minutes
    return m % 60 === 0 ? `${m / 60} hour${m === 60 ? '' : 's'} after your last visit` : `${m} minutes after your last visit`
})
const hasAnalytics = computed(() => props.services.googleAnalytics || props.services.clarity)
const yourChoice = computed(() => {
    const a = choice.value.analytics
    const parts = []
    if (hasAnalytics.value) parts.push(a === true ? 'analytics allowed' : a === false ? 'analytics refused' : 'no choice made yet about analytics')
    parts.push(choice.value.media ? 'videos play without asking' : 'videos ask before they play')
    return parts.join(', ')
})
</script>

<template>
    <LegalPage
        title="Cookie policy"
        subtitle="Which cookies this website uses, and how to change your choice."
        :updated="updated"
    >
        <h2>What cookies are</h2>
        <p>
            Cookies are small files a website stores in your browser. Some are needed for the site to work. Others,
            such as analytics cookies, are optional: we use those only if you agree.
        </p>

        <h2>Your choice</h2>
        <p>
            Your current choice: <strong>{{ yourChoice }}</strong>.
            You can change it at any time.
        </p>
        <p>
            <button
                type="button"
                class="inline-flex min-h-11 items-center rounded-xl bg-brand-600 px-4 text-sm font-semibold text-white hover:bg-brand-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2"
                @click="openSettings"
            >
                Change cookie settings
            </button>
        </p>
        <p>
            Your choice is saved in your own browser (in "local storage", under the name <code>cookie-consent</code>),
            not on our server. If you clear your browser data, we ask again.
        </p>

        <h2>Cookies needed for the site to work</h2>
        <p>These are always on. Without them you could not sign in, and forms could not be protected against misuse. They are not used to track you.</p>
        <div class="overflow-x-auto">
            <table>
                <thead>
                    <tr><th scope="col">Name</th><th scope="col">Purpose</th><th scope="col">Kept for</th></tr>
                </thead>
                <tbody>
                    <tr>
                        <td><code>{{ session.cookie }}</code></td>
                        <td>Keeps your visit together, for example so you stay signed in.</td>
                        <td>{{ sessionLife }}</td>
                    </tr>
                    <tr>
                        <td><code>XSRF-TOKEN</code></td>
                        <td>Protects forms against being sent from another website.</td>
                        <td>{{ sessionLife }}</td>
                    </tr>
                    <tr>
                        <td><code>remember_web_…</code></td>
                        <td>Keeps you signed in, only if you tick "Remember me" when signing in.</td>
                        <td>Up to 400 days, or until you sign out</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <template v-if="hasAnalytics">
            <h2>Analytics cookies (only with your consent)</h2>
            <p>These help us see how the site is used, so we can improve it. They are set only after you choose "Accept analytics".</p>
            <div class="overflow-x-auto">
                <table>
                    <thead>
                        <tr><th scope="col">Name</th><th scope="col">Service</th><th scope="col">Kept for</th></tr>
                    </thead>
                    <tbody>
                        <template v-if="services.googleAnalytics">
                            <tr><td><code>_ga</code></td><td>Google Analytics: tells visits apart</td><td>2 years</td></tr>
                            <tr><td><code>_ga_…</code></td><td>Google Analytics: keeps track of a visit</td><td>2 years</td></tr>
                        </template>
                        <template v-if="services.clarity">
                            <tr><td><code>_clck</code></td><td>Microsoft Clarity: recognises a returning browser</td><td>1 year</td></tr>
                            <tr><td><code>_clsk</code></td><td>Microsoft Clarity: links page views in one visit</td><td>1 day</td></tr>
                        </template>
                    </tbody>
                </table>
            </div>
            <p v-if="services.clarity">
                Microsoft Clarity may also set cookies on its own domain (clarity.ms). See the
                <a href="https://www.microsoft.com/privacy/privacystatement" target="_blank" rel="noopener noreferrer">Microsoft privacy statement</a>.
            </p>
            <p v-if="services.googleAnalytics">
                See also <a href="https://policies.google.com/technologies/cookies" target="_blank" rel="noopener noreferrer">how Google uses cookies</a>.
            </p>
        </template>

        <h2>Cookies from video and other services</h2>
        <p>
            Our sermon videos<template v-if="services.livestream"> and livestream</template> are played from YouTube
            (or Vimeo). The player is not loaded until you press play, so these services set nothing until then. Once
            a video plays, YouTube or Vimeo may store cookies or similar data under their own rules:
            <a href="https://policies.google.com/privacy" target="_blank" rel="noopener noreferrer">Google privacy policy</a>,
            <a href="https://vimeo.com/privacy" target="_blank" rel="noopener noreferrer">Vimeo privacy policy</a>.
        </p>
        <p v-if="services.stripe">
            When you give online you move to a payment page run by Stripe, which uses its own cookies to process the
            payment safely and prevent fraud. See the
            <a href="https://stripe.com/cookies-policy/legal" target="_blank" rel="noopener noreferrer">Stripe cookie policy</a>.
        </p>

        <h2>More information</h2>
        <p>
            Our <Link href="/privacy">privacy policy</Link> explains what personal data we collect and your rights.
        </p>
    </LegalPage>
</template>
