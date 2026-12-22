<?php

namespace Tests\Feature;

use App\Models\Church;
use App\Support\ServiceTimes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Dashboard → Settings saves one row per service ({name, day, time}); seeds use
 * one row per day ({day, times[]}). The public pages read `times`, so a church
 * whose times were edited in the dashboard got a blank homepage
 * ("Cannot read properties of undefined (reading 'join')"). Everything is now
 * normalised before it reaches a page.
 */
class ServiceTimesDisplayTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_rows_are_grouped_by_day(): void
    {
        $rows = [
            ['name' => 'Normal Sunday Service', 'day' => 'Sunday', 'time' => '13:00'],
            ['name' => 'Friday Service',        'day' => 'Friday', 'time' => '20:00'],
            ['name' => 'Second Service',        'day' => 'sunday', 'time' => '16:00'],
        ];

        $this->assertSame([
            ['day' => 'Sunday', 'times' => ['13:00', '16:00']],
            ['day' => 'Friday', 'times' => ['20:00']],
        ], ServiceTimes::forDisplay($rows));
    }

    public function test_seeded_rows_pass_through(): void
    {
        $rows = [['day' => 'Sunday', 'times' => ['10:00 AM', '12:00 PM']]];

        $this->assertSame($rows, ServiceTimes::forDisplay($rows));
    }

    public function test_incomplete_rows_are_dropped(): void
    {
        $rows = [
            ['day' => 'Sunday'],
            ['time' => '10:00'],
            ['day' => '', 'time' => '10:00'],
            'not a row',
            ['day' => 'Wednesday', 'time' => '  '],
        ];

        $this->assertSame([], ServiceTimes::forDisplay($rows));
        $this->assertSame([], ServiceTimes::forDisplay(null));
    }

    public function test_youth_meetings_are_read_strictly(): void
    {
        $youth = fn (array $row) => $row + ['type' => 'youth'];

        $this->assertSame([
            ['day' => 'Saturday', 'time' => '18:00', 'location' => 'Main hall'],
            ['day' => 'Sunday',   'time' => '00:30', 'location' => null],
        ], ServiceTimes::youthMeetings([
            $youth(['day' => 'saturday', 'time' => '6:00 PM', 'location' => ' Main hall ']),
            $youth(['day' => 'Saturday', 'time' => '18:00']),       // same moment, once
            $youth(['day' => 'Sunday', 'times' => ['12:30 am', '']]),
            $youth(['day' => 'Someday', 'time' => '18:00']),
            $youth(['day' => 'Friday', 'time' => 'evening']),
            $youth(['day' => 'Friday', 'time' => '25:00']),
            ['day' => 'Friday', 'time' => '20:00', 'type' => 'midweek'],
            'not a row',
        ]));
        $this->assertSame([], ServiceTimes::youthMeetings(null));
    }

    public function test_homepage_and_contact_receive_day_and_times(): void
    {
        $church = Church::create([
            'name'          => 'COP Amsterdam',
            'is_active'     => true,
            'service_times' => [
                ['name' => 'Normal Sunday Service', 'day' => 'Sunday', 'time' => '13:00'],
                ['name' => 'Friday Service',        'day' => 'Friday', 'time' => '20:00'],
            ],
        ]);
        app()->instance('church', $church);
        app()->instance('church.id', $church->id);

        $expected = [
            ['day' => 'Sunday', 'times' => ['13:00']],
            ['day' => 'Friday', 'times' => ['20:00']],
        ];

        $this->assertSame($expected, $this->get('/')->viewData('page')['props']['serviceTimes']);
        $this->assertSame($expected, $this->get('/contact')->viewData('page')['props']['serviceTimes']);
    }
}
