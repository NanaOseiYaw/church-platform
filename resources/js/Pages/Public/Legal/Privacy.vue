<script setup lang="ts">
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import LegalPage from '@/Components/Legal/LegalPage.vue'
import { useChurch } from '@/composables/useChurch'

/**
 * Privacy policy (GDPR / AVG art. 13 information).
 *
 * Every statement here describes what the code actually does. When a feature
 * changes (a new form, a new outside service), change this page with it and
 * bump LegalController::UPDATED.
 */
const props = defineProps<{
    updated: string
    services: { googleAnalytics: boolean; clarity: boolean; stripe: boolean; livestream: boolean }
}>()

const { church, contact } = useChurch()
const legal = computed(() => church.value.legal ?? { kvk: null, rsin: null, anbi: false })
const analytics = computed(() =>
    [props.services.googleAnalytics && 'Google Analytics', props.services.clarity && 'Microsoft Clarity'].filter(Boolean).join(' and '),
)
</script>

<template>
    <LegalPage
        title="Privacy policy"
        subtitle="What personal data we collect, why, and the choices you have."
        :updated="updated"
    >
        <h2 id="who">Who we are</h2>
        <p>
            <strong>{{ church.name }}</strong> ("we", "us") is a local assembly of The Church of Pentecost.
            We are responsible for the personal data described on this page.
        </p>
        <ul>
            <li v-if="contact.address">Address: {{ contact.address }}</li>
            <li v-if="contact.email">Email: <a :href="`mailto:${contact.email}`">{{ contact.email }}</a></li>
            <li v-if="contact.phone">Phone: {{ contact.phone }}</li>
            <li v-if="legal.kvk">Chamber of Commerce (KvK): {{ legal.kvk }}</li>
            <li v-if="legal.rsin">RSIN: {{ legal.rsin }}</li>
        </ul>
        <p>
            For any question about your data, or to use one of your rights, contact us
            <template v-if="contact.email">at <a :href="`mailto:${contact.email}`">{{ contact.email }}</a></template>
            <template v-else>through the <Link href="/contact">contact page</Link></template>.
        </p>

        <h2 id="what">What we collect and why</h2>

        <h3>When you send us a message</h3>
        <p>
            The contact form asks for your name, email address, a subject and your message. We use them only to
            answer you. The form sends your message by email to the church's inbox; the website itself does not
            keep a copy. We delete messages once they are no longer needed.
            <br><em>Legal basis: our legitimate interest in answering the questions people send us (GDPR art. 6(1)(f)).</em>
        </p>

        <h3>When you send a prayer request</h3>
        <p>
            You write your request and may add your name and email address; both are optional, and if you choose
            "Submit anonymously" we do not store them at all. A prayer request can say something about your faith
            or health, which the law treats as sensitive. We therefore store it only when you tick the consent box.
        </p>
        <ul>
            <li>Requests are stored on our website and can be read by the church leaders who have access to prayer requests in our members' area (administrators and coordinators).</li>
            <li>If you choose "Keep private", only church administrators can read it.</li>
            <li>We use your email address only if you would like us to get back to you.</li>
            <li>You can withdraw your consent and ask us to delete your request at any time.</li>
        </ul>
        <p><em>Legal basis: your explicit consent (GDPR art. 9(2)(a) and art. 6(1)(a)).</em></p>

        <h3>When you have an account (members, volunteers and staff)</h3>
        <p>
            Accounts give access to the members' area. We store your name, email address and password. Passwords are
            stored scrambled (hashed), so nobody, including us, can read them. Depending on your role, we also
            keep records that help the church run: the departments and teams you belong to, rotas and tasks,
            attendance, and messages and announcements sent to you.
        </p>
        <p>
            Church administrators can also record membership details: address, date of birth, gender, marital
            status, dates of salvation, baptism and membership, and an emergency contact. Some of these show your
            religious beliefs. We use them only within the church and do not share them outside it without your
            consent.
        </p>
        <p>
            <em>Legal basis: our legitimate interest in organising church life (GDPR art. 6(1)(f)); for details that
            show religious belief, the processing by a religious, not-for-profit body of data about its members
            (GDPR art. 9(2)(d)).</em>
        </p>
        <p>You can ask us to correct your details or delete your account at any time.</p>

        <h3>When you give online</h3>
        <p v-if="!services.stripe">Online giving is not open yet. Once it is, the following applies.</p>
        <p>
            Online gifts are handled by <strong>Stripe</strong>, our payment provider. You enter your payment details
            on Stripe's own page; we never see your card or bank details. Stripe tells us your name, email address,
            the amount, the fund you chose and the date. We keep these records for seven years, because Dutch tax
            law requires organisations to keep their financial records that long. Stripe's own use of your data is
            described in the <a href="https://stripe.com/privacy" target="_blank" rel="noopener noreferrer">Stripe privacy policy</a>.
        </p>
        <p><em>Legal basis: handling your gift (GDPR art. 6(1)(b)) and our legal duty to keep financial records (art. 6(1)(c)).</em></p>

        <h3>When you visit the website</h3>
        <p>
            Like every website, our server records technical details of each visit (such as your IP address, browser
            and the pages requested) in log files. We use them only to keep the site secure and working, and they are
            kept for a limited time. The cookies we use are explained in our <Link href="/cookies">cookie policy</Link>.
        </p>
        <p><em>Legal basis: our legitimate interest in a secure, working website (GDPR art. 6(1)(f)).</em></p>

        <template v-if="analytics">
            <h3>Analytics, only if you agree</h3>
            <p>
                If you accept analytics cookies, we use {{ analytics }} to see how visitors use the site, so we can
                improve it. Nothing is loaded from these services unless you agree, and you can change your choice at
                any time under "Cookie settings" at the bottom of every page.
            </p>
            <p><em>Legal basis: your consent (GDPR art. 6(1)(a)).</em></p>
        </template>

        <h3>Videos, sermons and social media</h3>
        <p>
            Sermons<template v-if="services.livestream"> and our livestream</template> are hosted on YouTube (or
            Vimeo). A video player is loaded only when you press play, and we tell you before it loads. Once it
            plays, YouTube or Vimeo receives your IP address and may set cookies.
        </p>
        <p>
            Some pages show preview pictures of our YouTube videos and our latest Instagram posts. These pictures are
            loaded straight from YouTube's and Instagram's servers, so those services can see your IP address when
            the picture loads. They do not set cookies through our site.
        </p>
        <p><em>Legal basis: your consent for the video player (GDPR art. 6(1)(a)); our legitimate interest in showing our own videos and posts (art. 6(1)(f)).</em></p>

        <h2 id="sharing">Who we share data with</h2>
        <p>We never sell your data. We share it only with services that help us run the website, and only what they need:</p>
        <ul>
            <li>our hosting provider, which runs the server the website and its data are stored on;</li>
            <li>an email service, which delivers emails such as password resets and messages from the church;</li>
            <li v-if="services.stripe">Stripe, for online giving;</li>
            <li v-if="services.googleAnalytics">Google, for Google Analytics, only if you accept analytics;</li>
            <li v-if="services.clarity">Microsoft, for Microsoft Clarity, only if you accept analytics;</li>
            <li>YouTube (Google), Vimeo and Instagram (Meta), as described above.</li>
        </ul>
        <p>
            We may also pass on data when the law requires us to, for example to the police or the tax authorities.
        </p>

        <h2 id="outside-eu">Data outside the European Union</h2>
        <p>
            Some of these services (such as Stripe, Google, Microsoft and Meta) may process data in the United States.
            They do so under the EU–US Data Privacy Framework or the European Commission's standard contractual
            clauses, which require the same level of protection as in the EU.
        </p>

        <h2 id="how-long">How long we keep data</h2>
        <ul>
            <li>Contact messages: until your question is dealt with and the message is no longer needed.</li>
            <li>Prayer requests: until you ask us to delete them, or until we delete them when they are no longer needed for prayer and pastoral care.</li>
            <li>Accounts and membership details: while you are part of the church or until you ask us to delete them.</li>
            <li>Gift records: seven years (legal requirement).</li>
            <li>Server logs: a limited time, for security.</li>
        </ul>

        <h2 id="rights">Your rights</h2>
        <p>You have the right to:</p>
        <ul>
            <li>see the personal data we hold about you;</li>
            <li>have it corrected or deleted;</li>
            <li>limit how we use it, or object to our use of it;</li>
            <li>receive it in a format you can take elsewhere;</li>
            <li>withdraw your consent at any time (this does not affect what we did before).</li>
        </ul>
        <p>
            Send your request to us using the details at the top of this page. We reply within one month. We may ask
            you to confirm who you are, so we never give your data to someone else.
        </p>
        <p>
            If you are unhappy with how we handle your data, please tell us. You also have the right to complain to
            the Dutch Data Protection Authority, the
            <a href="https://autoriteitpersoonsgegevens.nl" target="_blank" rel="noopener noreferrer">Autoriteit Persoonsgegevens</a>.
        </p>

        <h2 id="children">Children</h2>
        <p>
            If you are under 16, please ask a parent or guardian before you send us a prayer request or create an
            account. Where we rely on consent, Dutch law requires a parent's or guardian's consent for children under 16.
        </p>

        <h2 id="security">Security</h2>
        <p>
            The website uses an encrypted connection (HTTPS). Passwords are hashed. Access to the members' area is
            limited by role, so people see only what their role needs, and changes to settings are logged.
        </p>

        <h2 id="changes">Changes to this policy</h2>
        <p>
            When we change how we use personal data, we update this page and the date at the top.
        </p>
    </LegalPage>
</template>
