<?php

namespace Tests\Feature;

use App\Models\Church;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * "What to expect" answers for first-time visitors (language, length,
 * children, getting there, arrival) are written by the church in Settings →
 * Homepage and shown in the homepage's "New here?" section. Nothing has a
 * default: an unanswered question is simply absent, never filled with a
 * generic claim that may not be true for this church.
 */
class HomepageVisitInfoTest extends TestCase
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

    private function admin(): User
    {
        $user = User::factory()->create(['church_id' => $this->church->id]);
        $user->assignRole('church_admin');

        return $user;
    }

    private function visitProp(): array
    {
        return $this->get('/')->viewData('page')['props']['visitInfo'];
    }

    public function test_nothing_is_shown_until_the_church_answers(): void
    {
        $this->assertSame([], $this->visitProp());
    }

    public function test_answered_fields_appear_in_order_and_empty_ones_do_not(): void
    {
        $this->actingAs($this->admin())
            ->put('/dashboard/settings/homepage', [
                'visit' => [
                    'arrival'       => '  Look for the welcome team at the door.  ',
                    'language'      => 'English',
                    'children'      => '',
                    'duration'      => null,
                    'getting_there' => 'Metro 50/53/54, stop Ganzenhoef',
                ],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        auth()->logout();

        $this->assertSame([
            ['key' => 'language',      'label' => 'Language',        'text' => 'English'],
            ['key' => 'getting_there', 'label' => 'Getting there',   'text' => 'Metro 50/53/54, stop Ganzenhoef'],
            ['key' => 'arrival',       'label' => 'When you arrive', 'text' => 'Look for the welcome team at the door.'],
        ], $this->visitProp());
    }

    public function test_settings_page_round_trips_every_field(): void
    {
        $this->actingAs($this->admin());
        $this->put('/dashboard/settings/homepage', ['visit' => ['duration' => 'About two hours']]);

        $visit = $this->get('/dashboard/settings/homepage')->viewData('page')['props']['settings']['visit'];

        $this->assertSame([
            'language' => null, 'duration' => 'About two hours', 'children' => null,
            'getting_there' => null, 'arrival' => null,
        ], $visit);
    }

    public function test_answers_are_length_limited(): void
    {
        $this->actingAs($this->admin())
            ->put('/dashboard/settings/homepage', ['visit' => ['language' => str_repeat('a', 201)]])
            ->assertSessionHasErrors('visit.language');
    }

    public function test_saving_other_homepage_fields_keeps_answers_when_sent(): void
    {
        $this->actingAs($this->admin());
        $this->put('/dashboard/settings/homepage', ['visit' => ['language' => 'English']]);
        $this->put('/dashboard/settings/homepage', [
            'hero_description' => 'Welcome',
            'visit'            => ['language' => 'English'],
        ]);

        $this->assertSame('English', $this->church->fresh()->settings['homepage']['visit']['language']);
    }
}
