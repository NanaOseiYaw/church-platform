<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Resources\PublicEventResource;
use App\Models\Department;
use App\Models\Event;
use App\Services\EventService;
use App\Services\Instagram\InstagramService;
use App\Support\Ministries;
use App\Support\ServiceTimes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Public page for the Youth Ministry & PENSA.
 *
 * Everything factual comes from the dashboard, and the page leaves out whatever
 * is missing:
 *   - meeting day, time and place: Settings → Services, type "Youth meeting"
 *   - events: only those with a Youth or PENSA category, or linked to a youth
 *     department
 *   - photos: the church's own Instagram, once it is connected
 */
class YouthController extends Controller
{
    /** An event or department belongs here when its category or name has one of these. */
    private const KEYWORDS = ['youth', 'pensa'];

    public function __construct(
        private readonly EventService     $events,
        private readonly InstagramService $instagram,
    ) {}

    public function __invoke(): Response
    {
        $church   = app('church');
        $churchId = app('church.id');

        // BelongsToChurch global scope keeps this tenant-safe automatically.
        $departments = Department::query()
            ->where('is_active', true)
            ->where(fn (Builder $q) => $this->matchKeywords($q, 'name'))
            ->orderBy('id')
            ->get();

        $events = $churchId !== null
            ? $this->events->publicFeed(
                churchId: $churchId,
                limit: 4,
                upcomingOnly: true,
                filter: function (Builder $q) use ($departments) {
                    $this->matchKeywords($q, 'category');
                    $q->orWhereIn('department_id', $departments->pluck('id'));
                },
            )
            : collect();

        $timezone = $church?->timezone ?: config('app.timezone');
        $events   = $events->filter(fn (Event $e) => $this->startsAt($e, $timezone)->isFuture())->values();
        $next     = $events->first();

        return Inertia::render('Public/Youth', [
            // The leader's name is left out until the church wants it published.
            'ages'        => Ministries::find('youth')['ages'] ?? null,
            'slogan'      => Ministries::find('youth')['slogan'] ?? null,
            'meetings'    => ServiceTimes::youthMeetings($church?->service_times),
            'events'      => $events->map(fn ($e) => PublicEventResource::make($e)->toArray(request()))->values(),
            // What the countdown counts to; null hides it.
            'nextEvent'   => $next ? [
                'title'     => $next->title,
                'starts_at' => $this->startsAt($next, $timezone)->toIso8601String(),
            ] : null,
            // Six are shown; two spares replace a tile whose image fails.
            // Cached posts only: this never calls Meta during the request.
            'instagramPosts' => $this->instagram->posts(8),
        ]);
    }

    private function matchKeywords(Builder $query, string $column): void
    {
        foreach (self::KEYWORDS as $word) {
            $query->orWhereRaw("LOWER({$column}) LIKE ?", ["%{$word}%"]);
        }
    }

    /**
     * Event times are saved as typed (church time) but read back as UTC. Without
     * this the countdown ends one or two hours late in Amsterdam.
     */
    private function startsAt(Event $event, string $timezone): Carbon
    {
        return Carbon::instance($event->start_at)->shiftTimezone($timezone);
    }
}
