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
 */
class ServiceTimes
{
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
            if (! is_array($row)) {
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
        $days = ['sunday' => 0, 'monday' => 1, 'tuesday' => 2, 'wednesday' => 3,
                 'thursday' => 4, 'friday' => 5, 'saturday' => 6];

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
