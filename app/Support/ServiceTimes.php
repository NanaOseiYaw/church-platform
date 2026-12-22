<?php

namespace App\Support;

/**
 * Service times arrive in two shapes:
 *
 *   - Dashboard → Settings saves one row per service:
 *       ['name' => 'Normal Sunday Service', 'day' => 'Sunday', 'time' => '13:00']
 *   - Older seeds and config use one row per day:
 *       ['day' => 'Sunday', 'times' => ['10:00 AM', '12:00 PM']]
 *
 * Public pages render one line per day with its times, so everything is
 * normalised here to ['day' => ..., 'times' => [...]] — grouped by day in the
 * order the days first appear. Rows without a day or a time are dropped rather
 * than reaching the page half-filled (a missing `times` array once blanked the
 * whole homepage).
 *
 * Rows of type "youth" are not church services. They are left out of the general
 * lists (homepage, contact, livestream, dashboard) and shown on the Youth page,
 * so a newcomer never mistakes the youth meeting for a service.
 */
class ServiceTimes
{
    /** Weekdays in the order PHP's date('w') numbers them. */
    private const DAYS = ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'];

    /** True for a "Youth meeting" row from Dashboard → Settings → Services. */
    public static function isYouth(mixed $row): bool
    {
        return is_array($row) && mb_strtolower(trim((string) ($row['type'] ?? ''))) === 'youth';
    }

    /**
     * The youth meetings, one entry per day and time, on the 24-hour clock.
     * Rows with an unknown day or an unreadable time are dropped: no time on the
     * page is better than a wrong one.
     *
     * @return array<int, array{day: string, time: string, location: string|null}>
     */
    public static function youthMeetings(mixed $rows): array
    {
        $meetings = [];

        foreach (is_array($rows) ? $rows : [] as $row) {
            if (! self::isYouth($row)) {
                continue;
            }

            $day = mb_strtolower(trim((string) ($row['day'] ?? '')));
            if (! in_array($day, self::DAYS, true)) {
                continue;
            }

            $location = trim((string) ($row['location'] ?? ''));
            $times    = is_array($row['times'] ?? null) ? $row['times'] : [$row['time'] ?? ''];

            foreach ($times as $time) {
                $clock = self::clock($time);
                if ($clock !== null) {
                    $meetings["{$day} {$clock}"] ??= [
                        'day'      => ucfirst($day),
                        'time'     => $clock,
                        'location' => $location !== '' ? $location : null,
                    ];
                }
            }
        }

        return array_values($meetings);
    }

    /** "18:00", "18:00:00" or "6:00 PM" as "18:00"; null when it is not a time. */
    private static function clock(mixed $time): ?string
    {
        if (! is_string($time)
            || ! preg_match('/^(\d{1,2}):(\d{2})(?::\d{2})?\s*([ap]m)?$/i', trim($time), $m)) {
            return null;
        }

        $hour     = (int) $m[1];
        $meridiem = strtolower($m[3] ?? '');

        if ($meridiem !== '') {
            if ($hour < 1 || $hour > 12) {
                return null;
            }
            $hour = $hour % 12 + ($meridiem === 'pm' ? 12 : 0);
        }

        return $hour > 23 || (int) $m[2] > 59 ? null : sprintf('%02d:%s', $hour, $m[2]);
    }

    /**
     * @param  mixed  $rows
     * @return array<int, array{day: string, times: array<int, string>}>
     */
    public static function forDisplay(mixed $rows): array
    {
        if (! is_array($rows)) {
            return [];
        }

        $byDay = [];

        foreach ($rows as $row) {
            if (! is_array($row) || self::isYouth($row)) {
                continue;
            }

            $day = trim((string) ($row['day'] ?? ''));
            if ($day === '') {
                continue;
            }

            $times = [];
            if (isset($row['times']) && is_array($row['times'])) {
                $times = $row['times'];
            } elseif (isset($row['time'])) {
                $times = [$row['time']];
            }

            $times = array_values(array_filter(
                array_map(fn ($t) => trim((string) $t), $times),
                fn ($t) => $t !== '',
            ));
            if ($times === []) {
                continue;
            }

            $key = mb_strtolower($day);
            $byDay[$key] ??= ['day' => $day, 'times' => []];
            foreach ($times as $t) {
                if (! in_array($t, $byDay[$key]['times'], true)) {
                    $byDay[$key]['times'][] = $t;
                }
            }
        }

        return array_values($byDay);
    }

    /**
     * The next service from today on (today counts, since the service may still
     * be coming): its day, times, the date and how far away it is. Null when no
     * service times are set.
     *
     * @return array{day: string, times: array<int, string>, date: string, label: string}|null
     */
    public static function next(mixed $rows, ?\DateTimeInterface $now = null): ?array
    {
        $now  = $now ? \Illuminate\Support\Carbon::instance($now) : now();
        $days = array_flip(self::DAYS);

        $best = null;
        $bestAhead = PHP_INT_MAX;
        foreach (self::forDisplay($rows) as $service) {
            $dow = $days[mb_strtolower($service['day'])] ?? null;
            if ($dow === null) continue;
            $ahead = ($dow - (int) $now->format('w') + 7) % 7;
            if ($ahead < $bestAhead) {
                $bestAhead = $ahead;
                $best = $service;
            }
        }

        if ($best === null) {
            return null;
        }

        $date = $now->copy()->addDays($bestAhead);

        return [
            'day'   => $best['day'],
            'times' => $best['times'],
            'date'  => $date->format('D j M'),
            'label' => match ($bestAhead) {
                0       => 'Today',
                1       => 'Tomorrow',
                default => 'In ' . $bestAhead . ' days',
            },
        ];
    }
}
