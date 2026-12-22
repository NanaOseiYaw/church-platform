<?php

namespace Tests\Feature;

use App\Models\Church;
use App\Models\Department;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class YouthPageTest extends TestCase
{
    use RefreshDatabase;

    private Church $church;

    protected function setUp(): void
    {
        parent::setUp();

        // A single church is enough: ResolveTenant falls back to the first
        // church for guests on public routes.
        $this->church = Church::create([
            'name' => 'Test Church',
            'slug' => 'test-' . uniqid(),
        ]);
    }

    public function test_youth_page_renders_with_upcoming_events_and_keeps_the_leader_private(): void
    {
        $leader = User::factory()->create([
            'church_id' => $this->church->id,
            'name'      => 'Pastor Mensah',
        ]);

        Department::create([
            'church_id'      => $this->church->id,
            'name'           => 'Youth Ministry',
            'slug'           => 'youth-ministry',
            'is_active'      => true,
            'coordinator_id' => $leader->id,
        ]);

        // A published, public, upcoming event — must surface in the feed.
        Event::create([
            'church_id'    => $this->church->id,
            'created_by'   => $leader->id,
            'title'        => 'Youth Hangout',
            'description'  => 'A fun night of worship and friends.',
            'location'     => 'Main Hall',
            'category'     => 'Youth',
            'start_at'     => now()->addDays(3),
            'end_at'       => now()->addDays(3)->addHours(2),
            'all_day'      => false,
            'visibility'   => 'public',
            'is_public'    => true,
            'is_cancelled' => false,
            'published_at' => now()->subDay(),
            'is_featured'  => false,
        ]);

        $response = $this->get('/ministries/youth');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Public/Youth')
            ->where('ages', '13–30')
            ->where('slogan', ['Arise and shine!', 'Remember your Creator now!', 'This is our time!'])
            ->has('events', 1)
            ->where('events.0.title', 'Youth Hangout')
            ->where('events.0.location', 'Main Hall')
        );
        $response->assertDontSee('Pastor Mensah');
    }

    public function test_youth_page_renders_with_empty_events_when_none_exist(): void
    {
        $response = $this->get('/ministries/youth');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Public/Youth')
            ->has('events', 0)
        );
    }

    public function test_past_and_unpublished_events_are_excluded(): void
    {
        $author = User::factory()->create(['church_id' => $this->church->id]);

        // Past event — excluded by the upcoming() scope.
        Event::create([
            'church_id'    => $this->church->id,
            'created_by'   => $author->id,
            'title'        => 'Last Year Camp',
            'category'     => 'Youth',
            'start_at'     => now()->subWeek(),
            'end_at'       => now()->subWeek()->addHours(2),
            'all_day'      => false,
            'visibility'   => 'public',
            'is_public'    => true,
            'is_cancelled' => false,
            'published_at' => now()->subMonth(),
        ]);

        // Draft (unpublished) upcoming event — excluded by publiclyVisible().
        Event::create([
            'church_id'    => $this->church->id,
            'created_by'   => $author->id,
            'title'        => 'Secret Draft',
            'category'     => 'Youth',
            'start_at'     => now()->addDays(2),
            'end_at'       => now()->addDays(2)->addHours(2),
            'all_day'      => false,
            'visibility'   => 'public',
            'is_public'    => true,
            'is_cancelled' => false,
            'published_at' => null,
        ]);

        $response = $this->get('/ministries/youth');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Public/Youth')
            ->has('events', 0)
        );
    }

    private function event(array $attributes): Event
    {
        return Event::create($attributes + [
            'church_id'    => $this->church->id,
            'created_by'   => User::factory()->create(['church_id' => $this->church->id])->id,
            'title'        => 'Event',
            'start_at'     => now()->addDays(3),
            'all_day'      => false,
            'visibility'   => 'public',
            'is_public'    => true,
            'is_cancelled' => false,
            'published_at' => now()->subDay(),
        ]);
    }

    private function props(string $url = '/ministries/youth'): array
    {
        return $this->get($url)->assertOk()->viewData('page')['props'];
    }

    public function test_events_of_other_ministries_are_left_out_even_when_they_come_first(): void
    {
        $department = Department::create([
            'church_id' => $this->church->id, 'name' => 'Youth choir',
            'slug' => 'youth-choir', 'is_active' => true,
        ]);

        // Five earlier church events: they must not use up the limit either.
        foreach (range(1, 5) as $i) {
            $this->event(['title' => "Prayer {$i}", 'category' => 'Prayer', 'start_at' => now()->addDays($i)]);
        }
        $this->event(['title' => 'No category', 'category' => null, 'start_at' => now()->addDay()]);
        $this->event(['title' => 'Camp', 'category' => ' YOUTH camp', 'start_at' => now()->addDays(10)]);
        $this->event(['title' => 'Campus night', 'category' => 'Pensa', 'start_at' => now()->addDays(11)]);
        $this->event(['title' => 'By department', 'category' => null, 'department_id' => $department->id, 'start_at' => now()->addDays(12)]);
        $this->event(['title' => 'Members', 'category' => 'Youth', 'visibility' => 'members_only', 'start_at' => now()->addDays(2)]);

        $props = $this->props();

        $this->assertSame(['Camp', 'By department'], array_column($props['events'], 'title'));
        $this->assertSame('Camp', $props['nextEvent']['title']);

        // PENSA is left off the public site for now, also when an event uses it.
        $this->get('/ministries/youth')->assertDontSee('pensa', false)->assertDontSee('PENSA', false);
        $this->get('/ministries')->assertDontSee('PENSA', false);
    }

    public function test_the_countdown_uses_church_time(): void
    {
        $this->church->update(['timezone' => 'Europe/Amsterdam']);
        $this->travelTo('2026-07-04 12:00:00'); // UTC; 14:00 in Amsterdam
        $this->event(['title' => 'Summer night', 'category' => 'Youth', 'start_at' => '2026-07-04 18:00:00']);

        $props = $this->props();
        $this->assertSame('2026-07-04T18:00:00+02:00', $props['nextEvent']['starts_at']);
        $this->assertSame('18:00', $props['events'][0]['time']);

        // 18:30 in Amsterdam: it has started, although 18:00 UTC has not passed.
        $this->travelTo('2026-07-04 16:30:00');
        $props = $this->props();
        $this->assertSame([], $props['events']);
        $this->assertNull($props['nextEvent']);
    }

    public function test_the_meeting_comes_from_settings_and_stays_off_the_service_lists(): void
    {
        $this->church->update(['service_times' => [
            ['name' => 'Sunday Service', 'day' => 'Sunday', 'time' => '13:00', 'type' => 'main'],
            ['name' => 'Youth', 'day' => 'Saturday', 'time' => '18:00', 'type' => 'youth', 'location' => ''],
        ]]);

        $this->assertSame(
            [['day' => 'Saturday', 'time' => '18:00', 'location' => null]],
            $this->props()['meetings'],
        );

        $services = [['day' => 'Sunday', 'times' => ['13:00']]];
        $this->assertSame($services, $this->props('/')['serviceTimes']);
        $this->assertSame($services, $this->props('/contact')['serviceTimes']);

        // On a Saturday the next livestream is still Sunday's service.
        $this->travelTo('2026-07-04 10:00:00');
        $this->assertSame('Sunday Service', $this->props('/live')['nextService']['title']);
    }

    public function test_no_meeting_is_claimed_when_none_is_set(): void
    {
        $this->assertSame([], $this->props()['meetings']);
    }
}
