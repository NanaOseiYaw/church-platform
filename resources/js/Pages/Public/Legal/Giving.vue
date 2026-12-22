<script setup lang="ts">
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import LegalPage from '@/Components/Legal/LegalPage.vue'
import { useChurch } from '@/composables/useChurch'

/**
 * Giving terms, including the refund policy for online gifts.
 *
 * The tax paragraph depends on Settings → Profile: only a church the
 * Belastingdienst lists as an ANBI may say gifts can be tax-deductible.
 */
const props = defineProps<{
    updated: string
    services: { googleAnalytics: boolean; clarity: boolean; stripe: boolean; livestream: boolean }
}>()

const { church, contact } = useChurch()
const legal = computed(() => church.value.legal ?? { kvk: null, rsin: null, anbi: false })
</script>

<template>
    <LegalPage
        title="Giving terms"
        subtitle="How online gifts work, and what to do if something goes wrong."
        :updated="updated"
    >
        <p v-if="!props.services.stripe">
            <strong>Online giving is not open yet.</strong> These terms will apply once it is. Until then you can give
            in person during a service, or <Link href="/contact">contact us</Link>.
        </p>

        <h2>Your gift</h2>
        <p>
            A gift to {{ church.name }} is a voluntary donation. You do not receive goods or services in return.
            Gifts are made in euros. You pay only the amount you choose; the fee Stripe charges for each payment is
            paid by the church.
        </p>
        <p>
            Online payments are handled by <strong>Stripe</strong>. You enter your payment details on Stripe's own
            secure page; we never see your card or bank details.
        </p>

        <h2>How we use your gift</h2>
        <p>
            We use your gift for the purpose you chose. If that purpose can no longer be carried out, we use it for
            the general work of the church.
        </p>

        <h2>Refunds</h2>
        <p>
            Because a gift is not a purchase, the 14-day cooling-off period for online purchases does not apply,
            and gifts are normally not refunded. We do refund gifts that were made by mistake, for example:
        </p>
        <ul>
            <li>you gave the wrong amount;</li>
            <li>the same gift went through twice;</li>
            <li>someone used your card or account without your permission.</li>
        </ul>
        <p>
            Contact us as soon as possible
            <template v-if="contact.email">at <a :href="`mailto:${contact.email}`">{{ contact.email }}</a></template>
            <template v-else>through the <Link href="/contact">contact page</Link></template>,
            with the date, the amount and the email address you used. We check each request and refund approved
            ones through Stripe to the card or account you paid with. Stripe usually takes 5 to 10 working days to
            return the money.
        </p>
        <p>
            Your rights with your bank or card company (such as disputing a payment you did not authorise) are not
            affected.
        </p>

        <h2>Tax</h2>
        <p v-if="legal.anbi">
            {{ church.name }} is registered with the Belastingdienst as an ANBI (a public benefit organisation)<template v-if="legal.rsin">,
            RSIN {{ legal.rsin }}</template>. Gifts to an ANBI can, under conditions, be deducted from your income tax in
            the Netherlands. See the
            <a href="https://www.belastingdienst.nl/wps/wcm/connect/nl/aftrek-en-kortingen/content/gift-aftrekken" target="_blank" rel="noopener noreferrer">Belastingdienst</a>
            for the rules.
        </p>
        <p v-else>
            We cannot tell you whether your gift is tax-deductible. For the rules, see the
            <a href="https://www.belastingdienst.nl/wps/wcm/connect/nl/aftrek-en-kortingen/content/gift-aftrekken" target="_blank" rel="noopener noreferrer">Belastingdienst</a>.
        </p>

        <h2>Your data</h2>
        <p>
            Stripe tells us your name, email address, the amount, the fund and the date of your gift. We keep these
            records for seven years, as Dutch tax law requires. Read more in our <Link href="/privacy">privacy policy</Link>.
        </p>

        <h2>Questions</h2>
        <p>
            For any question about your gift, <Link href="/contact">contact us</Link>.
        </p>
    </LegalPage>
</template>
