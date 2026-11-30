<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Resources\AnnouncementResource;
use App\Http\Resources\EventResource;
use App\Http\Resources\TaskResource;
use App\Models\Announcement;
use App\Models\Church;
use App\Models\Sermon;
use App\Support\ServiceTimes;
use App\Models\AttendanceSession;
use App\Models\Event;
use App\Models\AuditLog;
use App\Models\Task;
use App\Models\VolunteerAssignment;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user     = $request->user();
        $churchId = $this->resolvedChurchId();

        $upcomingEvents = Event::forChurch($churchId)
            ->published()
            ->visibleTo($user)                // hide department_only events from non-members
            ->where('start_at', '>=', now())
            ->orderBy('start_at')
            ->take(5)
            ->get();

        $recentAnnouncements = Announcement::forChurch($churchId)
            ->published()
            ->visibleTo($user)   // scope hides department_only announcements from non-members
            ->orderByDesc('is_pinned')
            ->orderByDesc('published_at')
            ->take(5)
            ->get();

        // Use ->active() so tasks with status='overdue' (set by the scheduler) are
        // included alongside 'pending'/'in_progress' ones. The TaskResource computes
        // is_overdue from due_at, keeping the visual indicator consistent.
        $myTasks = Task::forChurch($churchId)
            ->where('assigned_to', $user->id)
            ->active()
            ->orderByRaw("CASE status WHEN 'overdue' THEN 0 WHEN 'in_progress' THEN 1 ELSE 2 END")
            ->orderBy('due_at')
            ->take(5)
            ->get();

        // ── This week ─────────────────────────────────────────────────────────
        // The facts a volunteer or leader opens the dashboard for, instead of a
        // row of totals: the next service, the last attendance (with how long
        // ago it was) and the latest sermon. Each part only for roles that can
        // see it; null when there is nothing to show.
        $church = Church::find($churchId);

        $lastSession = $user->hasPermissionTo('attendance.view')
            ? AttendanceSession::forChurch($churchId)
                ->where('status', 'completed')
                ->orderByDesc('scheduled_at')
                ->withCount([
                    'attendances',
                    'attendances as present_count' => fn ($q) => $q->where('status', 'present'),
                ])
                ->first()
            : null;

        $latestSermon = $user->hasPermissionTo('sermons.view')
            ? Sermon::whereNotNull('preached_at')->latest('preached_at')->first()
            : null;

        $thisWeek = [
            'nextService' => ServiceTimes::next($church?->service_times ?? []),
            'lastAttendance' => $lastSession ? [
                'id'      => $lastSession->id,
                'title'   => $lastSession->title,
                'date'    => $lastSession->scheduled_at?->format('D j M'),
                'ago'     => $lastSession->scheduled_at?->diffForHumans(),
                'present' => (int) ($lastSession->present_count ?? 0),
                'total'   => (int) ($lastSession->attendances_count ?? 0),
            ] : null,
            'latestSermon' => $latestSermon ? [
                'id'    => $latestSermon->id,
                'title' => $latestSermon->title,
                'date'  => $latestSermon->preached_at?->format('D j M'),
                'ago'   => $latestSermon->preached_at?->diffForHumans(),
            ] : null,
            'canSeeAttendance' => $user->hasPermissionTo('attendance.view'),
            'canSeeSermons'    => $user->hasPermissionTo('sermons.view'),
        ];

        // The weekly jobs, as buttons — only the ones this person may do.
        $quickActions = array_values(array_filter([
            $user->hasPermissionTo('events.create')
                ? ['key' => 'event', 'label' => 'New event', 'href' => '/dashboard/events/create'] : null,
            $user->hasPermissionTo('announcements.create')
                ? ['key' => 'announcement', 'label' => 'Post announcement', 'href' => '/dashboard/announcements/create'] : null,
            $user->can('update', Church::class)
                ? ['key' => 'homepage', 'label' => 'Edit homepage', 'href' => '/dashboard/settings/homepage'] : null,
            $user->hasPermissionTo('attendance.manage')
                ? ['key' => 'attendance', 'label' => 'Record attendance', 'href' => '/dashboard/attendance/create'] : null,
        ]));

        // Recent activity widget — only for users with audit.view permission
        $recentActivity = [];
        if ($user->can('audit.view')) {
            try {
                $activityQuery = AuditLog::where('church_id', $churchId)
                    // Sign-ins and sign-outs are noise on the home page; the
                    // Audit Log still records and shows them.
                    ->where('action', 'not like', 'auth.%')
                    ->with('user:id,name,avatar')
                    ->latest()
                    ->limit(8);

                // Coordinators: scope to their departments
                if (! $user->hasRole('church_admin') && ! $user->hasRole('super_admin')) {
                    $deptIds = $user->departments()->pluck('departments.id')->map(fn ($id) => (int) $id)->toArray();
                    if (! empty($deptIds)) {
                        $placeholders = implode(',', $deptIds);
                        $activityQuery->whereRaw("json_extract(metadata, '$.department_id') IN ({$placeholders})");
                    } else {
                        $activityQuery->whereRaw('0 = 1');
                    }
                }

                $recentActivity = $activityQuery->get()->map(fn ($log) => [
                    'id'          => $log->id,
                    'action'      => $log->action,
                    'target_name' => $log->target_name,
                    'created_at'  => $log->created_at?->toISOString(),
                    'actor'       => $log->user
                        ? ['id' => $log->user->id, 'name' => $log->user->name, 'avatar' => $log->user->avatar]
                        : null,
                ]);
            } catch (\Throwable) {
                // Audit table may not exist on first deploy
            }
        }

        // Upcoming assignments for this user — next 30 days, any plan status, max 3
        $myUpcomingAssignments = [];
        try {
            $myUpcomingAssignments = VolunteerAssignment::where('user_id', $user->id)
                ->where('status', '!=', 'declined')
                ->with(['planPosition.plan', 'planPosition.servingPosition'])
                ->whereHas('planPosition.plan', fn ($q) =>
                    $q->where('scheduled_at', '>=', now()->startOfDay())
                      ->where('scheduled_at', '<',  now()->addDays(30))
                )
                ->get()
                ->sortBy('planPosition.plan.scheduled_at')
                ->take(3)
                ->map(fn ($a) => [
                    'id'                     => $a->id,
                    'status'                 => $a->status,
                    'plan_title'             => $a->planPosition->plan->title,
                    'plan_status'            => $a->planPosition->plan->status,
                    'scheduled_at_formatted' => $a->planPosition->plan->scheduled_at?->format('D, j M'),
                    'position'               => $a->planPosition->servingPosition?->name,
                ])
                ->values()
                ->all();
        } catch (\Throwable) {
            // Silently fail if scheduling tables don't exist yet
        }

        // Pass resources directly to Inertia so PropsResolver calls toResponse()->getData(true),
        // which runs resolve() + filter() on each item — properly stripping MissingValue keys
        // (unloaded relations). Calling ->toArray() directly bypasses filter() and leaves
        // MissingValue / null-collection AnonymousResourceCollection objects in the prop array,
        // causing json_encode to crash when it tries to serialize them.
        return Inertia::render('Dashboard/Home', [
            'upcomingEvents'      => EventResource::collection($upcomingEvents),
            'recentAnnouncements' => AnnouncementResource::collection($recentAnnouncements),
            'myTasks'             => TaskResource::collection($myTasks),
            'thisWeek'            => $thisWeek,
            'quickActions'        => $quickActions,
            'recentActivity'      => $recentActivity,
            'myUpcomingAssignments' => $myUpcomingAssignments,
        ]);
    }
}
