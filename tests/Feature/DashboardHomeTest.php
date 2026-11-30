<?php

namespace Tests\Feature;

use App\Models\Church;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The dashboard home opens on "This week" (next service, last attendance,
 * latest sermon) and the weekly jobs as quick actions — each part only for
 * roles allowed to see or do it. The old row of totals is gone.
 */
class DashboardHomeTest extends TestCase
{
    use RefreshDatabase;

    private Church $church;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->church = Church::create([
            'name'          => 'COP Amsterdam',
            'is_active'     => true,
            'service_times' => [['name' => 'Sunday Service', 'day' => 'Sunday', 'time' => '13:00']],
        ]);
        app()->instance('church', $this->church);
        app()->instance('church.id', $this->church->id);
    }

    private function as(string $role): array
    {
        $user = User::factory()->create(['church_id' => $this->church->id]);
        $user->assignRole($role);

        return $this->actingAs($user)->get('/dashboard')->assertOk()->viewData('page')['props'];
    }

    public function test_admin_gets_this_week_and_all_quick_actions(): void
    {
        $props = $this->as('church_admin');

        $this->assertArrayNotHasKey('stats', $props);
        $this->assertSame('Sunday', $props['thisWeek']['nextService']['day']);
        $this->assertSame(['13:00'], $props['thisWeek']['nextService']['times']);
        $this->assertTrue($props['thisWeek']['canSeeAttendance']);
        $this->assertNull($props['thisWeek']['lastAttendance']);
        $this->assertSame(
            ['event', 'announcement', 'homepage', 'attendance'],
            array_column($props['quickActions'], 'key'),
        );
    }

    public function test_member_sees_no_admin_actions_or_attendance(): void
    {
        $props = $this->as('member');

        $this->assertNotContains('homepage', array_column($props['quickActions'], 'key'));
        $this->assertNotContains('attendance', array_column($props['quickActions'], 'key'));
        $this->assertFalse($props['thisWeek']['canSeeAttendance']);
        $this->assertNull($props['thisWeek']['lastAttendance']);
    }

    public function test_settings_opens_on_church_profile_not_a_second_dashboard(): void
    {
        $admin = User::factory()->create(['church_id' => $this->church->id]);
        $admin->assignRole('church_admin');

        $this->actingAs($admin)->get('/dashboard/settings')
            ->assertRedirect(route('dashboard.settings.profile'));
    }

    public function test_next_service_counts_today_and_reports_distance(): void
    {
        $sunday = \Illuminate\Support\Carbon::parse('2026-11-29 09:00'); // a Sunday
        $rows   = [['day' => 'Sunday', 'time' => '13:00'], ['day' => 'Friday', 'time' => '20:00']];

        $this->assertSame('Today', \App\Support\ServiceTimes::next($rows, $sunday)['label']);

        $monday = $sunday->copy()->addDay();
        $next   = \App\Support\ServiceTimes::next($rows, $monday);
        $this->assertSame('Friday', $next['day']);
        $this->assertSame('In 4 days', $next['label']);

        $this->assertNull(\App\Support\ServiceTimes::next([]));
    }
}
