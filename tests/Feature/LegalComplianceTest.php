<?php

namespace Tests\Feature;

use App\Mail\ContactFormMail;
use App\Models\Church;
use App\Models\PrayerRequest;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * The legal pages, consent and the promises the public forms make.
 */
class LegalComplianceTest extends TestCase
{
    use RefreshDatabase;

    private Church $church;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->church = Church::create(['name' => 'COP Amsterdam', 'is_active' => true]);
        app()->instance('church', $this->church);
        app()->instance('church.id', $this->church->id);
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create(['church_id' => $this->church->id]);
        $user->assignRole($role);

        return $user;
    }

    // ── Legal pages ──────────────────────────────────────────────────────────

    public function test_each_legal_page_renders_for_guests(): void
    {
        foreach (['/privacy' => 'Privacy', '/cookies' => 'Cookies', '/terms' => 'Terms', '/giving-terms' => 'Giving'] as $url => $page) {
            $this->get($url)
                ->assertOk()
                ->assertInertia(fn ($p) => $p->component("Public/Legal/{$page}")->has('updated')->has('services'));
        }
    }

    public function test_legal_pages_stay_readable_in_privacy_mode(): void
    {
        // The sign-in page links to them, so they must not bounce to /login.
        $this->church->update(['settings' => ['website' => ['privacy_mode' => true]]]);

        $this->get('/privacy')->assertOk();
        $this->get('/terms')->assertOk();
        $this->get('/events')->assertRedirect('/login');
    }

    public function test_legal_pages_report_only_services_that_are_switched_on(): void
    {
        $this->get('/privacy')->assertInertia(fn ($p) => $p
            ->where('services.googleAnalytics', false)
            ->where('services.clarity', false)
            ->where('services.stripe', false));

        $this->church->update(['settings' => ['seo' => ['google_analytics_id' => 'G-ABC123XYZ']]]);

        $this->get('/privacy')->assertInertia(fn ($p) => $p->where('services.googleAnalytics', true));
    }

    public function test_cookie_policy_names_the_real_session_cookie(): void
    {
        $this->get('/cookies')->assertInertia(fn ($p) => $p
            ->where('session.cookie', config('session.cookie'))
            ->where('session.minutes', (int) config('session.lifetime')));
    }

    public function test_analytics_scripts_are_not_in_the_page_before_consent(): void
    {
        $this->church->update(['settings' => ['seo' => ['google_analytics_id' => 'G-ABC123XYZ', 'clarity_id' => 'abc123def']]]);

        $html = $this->get('/')->getContent();

        $this->assertStringNotContainsString('googletagmanager.com', $html);
        $this->assertStringNotContainsString('clarity.ms', $html);
    }

    // ── Prayer requests ──────────────────────────────────────────────────────

    public function test_prayer_request_needs_explicit_consent(): void
    {
        $this->post('/prayer', ['request' => 'Please pray for my health.'])
            ->assertSessionHasErrors('consent');

        $this->assertSame(0, PrayerRequest::count());
    }

    public function test_prayer_request_is_stored_with_consent(): void
    {
        $this->post('/prayer', ['request' => 'Please pray for my family.', 'consent' => true])
            ->assertSessionHasNoErrors();

        $this->assertSame(1, PrayerRequest::count());
    }

    public function test_private_prayer_requests_are_hidden_from_coordinators(): void
    {
        PrayerRequest::create(['church_id' => $this->church->id, 'request' => 'Open request', 'is_private' => false]);
        PrayerRequest::create(['church_id' => $this->church->id, 'request' => 'Private request', 'is_private' => true]);

        $this->actingAs($this->userWithRole('coordinator'))
            ->get('/dashboard/prayer-requests')
            ->assertOk()
            ->assertInertia(fn ($p) => $p
                ->has('requests.data', 1)
                ->where('requests.data.0.request', 'Open request')
                ->where('stats.total', 1));

        $this->actingAs($this->userWithRole('church_admin'))
            ->get('/dashboard/prayer-requests')
            ->assertInertia(fn ($p) => $p->has('requests.data', 2)->where('stats.total', 2));
    }

    // ── Contact form ─────────────────────────────────────────────────────────

    public function test_contact_form_says_so_when_the_message_could_not_be_sent(): void
    {
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('SMTP down'));

        $this->from('/contact')->post('/contact', [
            'name' => 'Ama', 'email' => 'ama@example.com', 'subject' => 'Hello', 'message' => 'Hi there',
        ])->assertRedirect('/contact')
          ->assertSessionHas('error')
          ->assertSessionMissing('success');
    }

    public function test_contact_form_thanks_the_visitor_when_sent(): void
    {
        Mail::fake();

        $this->from('/contact')->post('/contact', [
            'name' => 'Ama', 'email' => 'ama@example.com', 'subject' => 'Hello', 'message' => 'Hi there',
        ])->assertSessionHas('success');

        Mail::assertSent(ContactFormMail::class);
    }

    // ── Giving ───────────────────────────────────────────────────────────────

    public function test_giving_page_never_shows_invented_funds(): void
    {
        // An admin who saved Settings → Donations without funds stores [].
        $this->church->update(['settings' => ['donations' => ['funds' => []]]]);

        $this->get('/give')->assertInertia(fn ($p) => $p
            ->has('funds', 1)
            ->where('funds.0.id', 'general'));
    }

    // ── Business details and settings ────────────────────────────────────────

    public function test_profile_saves_rsin_and_anbi_and_shares_them(): void
    {
        $this->actingAs($this->userWithRole('church_admin'));

        $this->put('/dashboard/settings/profile', [
            'name' => 'COP Amsterdam', 'registration_number' => '12345678', 'rsin' => '123456789', 'anbi' => true,
        ])->assertSessionHasNoErrors();

        $this->church->refresh();
        app()->instance('church', $this->church);
        $this->assertSame('123456789', $this->church->settings['legal']['rsin']);

        $this->get('/privacy')->assertInertia(fn ($p) => $p
            ->where('church.legal.kvk', '12345678')
            ->where('church.legal.rsin', '123456789')
            ->where('church.legal.anbi', true));
    }

    public function test_rsin_must_be_nine_digits(): void
    {
        $this->actingAs($this->userWithRole('church_admin'));

        $this->put('/dashboard/settings/profile', ['name' => 'COP Amsterdam', 'rsin' => '12 34'])
            ->assertSessionHasErrors('rsin');
    }

    public function test_analytics_ids_must_have_the_expected_format(): void
    {
        $this->actingAs($this->userWithRole('church_admin'));

        $this->put('/dashboard/settings/seo', ['google_analytics_id' => "G-1');alert(1);//"])
            ->assertSessionHasErrors('google_analytics_id');

        $this->put('/dashboard/settings/seo', ['google_analytics_id' => 'G-ABC123XYZ', 'clarity_id' => 'abc123def'])
            ->assertSessionHasNoErrors();
    }
}
