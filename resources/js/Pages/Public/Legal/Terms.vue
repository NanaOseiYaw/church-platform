<script setup lang="ts">
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import LegalPage from '@/Components/Legal/LegalPage.vue'
import { useChurch } from '@/composables/useChurch'

defineProps<{
    updated: string
    services: { googleAnalytics: boolean; clarity: boolean; stripe: boolean; livestream: boolean }
}>()

const { church, contact } = useChurch()
const legal = computed(() => church.value.legal ?? { kvk: null, rsin: null, anbi: false })
</script>

<template>
    <LegalPage
        title="Terms of use"
        subtitle="The rules for using this website and the members' area."
        :updated="updated"
    >
        <h2>About these terms</h2>
        <p>
            This website is run by <strong>{{ church.name }}</strong><template v-if="contact.address">,
            {{ contact.address }}</template><template v-if="legal.kvk"> (KvK {{ legal.kvk }})</template>.
            By using it you accept these terms. If you do not agree with them, please do not use the site.
        </p>

        <h2>Using the website</h2>
        <p>You are welcome to read, watch and share what is on this website. Please do not:</p>
        <ul>
            <li>use it for anything unlawful, or to harm, threaten or harass anyone;</li>
            <li>send spam, advertising or misleading messages through its forms;</li>
            <li>try to get into parts of the site you are not allowed to use, or disrupt how it works;</li>
            <li>collect other people's details from it.</li>
        </ul>

        <h2>Accounts and the members' area</h2>
        <p>
            Accounts are for members, volunteers and staff of the church. Keep your password to yourself and tell us
            straight away if you think someone else is using your account. You are responsible for what you post or
            change with your account.
        </p>
        <p>
            Information in the members' area (such as rotas, contact details and prayer requests) is shared with you
            for church purposes only. Do not pass it on to others.
        </p>
        <p>
            We may suspend or close an account that breaks these terms, or that is no longer needed.
        </p>

        <h2>Content and copyright</h2>
        <p>
            The texts, photos, videos, sermons and designs on this website belong to {{ church.name }}, to The Church
            of Pentecost, or to the people who made them. The name and logo of The Church of Pentecost belong to
            The Church of Pentecost.
        </p>
        <p>
            You may view, listen to and share links to our content for personal, non-commercial use. Please ask us
            before copying, publishing or reusing it in any other way. If you believe something on this website
            uses your work without permission, contact us and we will look into it promptly.
        </p>

        <h2>Accuracy and changes</h2>
        <p>
            We do our best to keep the information on this website correct and up to date, but service times,
            events and other details can change. If something matters to you, check with us first.
        </p>

        <h2>Links to other websites</h2>
        <p>
            This website links to other websites, such as YouTube, Instagram and Stripe. We are not responsible
            for their content or how they handle your data.
        </p>

        <h2>Giving</h2>
        <p>Online gifts are covered by our separate <Link href="/giving-terms">giving terms</Link>.</p>

        <h2>Liability</h2>
        <p>
            We provide this website free of charge and as it is. As far as the law allows, we are not liable for
            damage caused by using it, or by it being unavailable. This does not limit any liability that the law
            does not allow us to limit, such as for damage caused on purpose or through gross negligence.
        </p>

        <h2>Changes to these terms</h2>
        <p>We may change these terms. The date at the top of this page shows when they last changed.</p>

        <h2>Law and disputes</h2>
        <p>
            Dutch law applies to these terms. If we cannot resolve a disagreement together, it goes to the competent
            court in Amsterdam, unless the law gives you the right to go to a different court.
        </p>

        <h2>Contact</h2>
        <p>
            Questions about these terms?
            <template v-if="contact.email">Email us at <a :href="`mailto:${contact.email}`">{{ contact.email }}</a> or use</template>
            <template v-else>Use</template>
            the <Link href="/contact">contact page</Link>.
        </p>
    </LegalPage>
</template>
