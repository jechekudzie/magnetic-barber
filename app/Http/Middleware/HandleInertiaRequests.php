<?php

namespace App\Http\Middleware;

use App\Models\Branch;
use App\Models\Payment;
use App\Services\ReminderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    /**
     * The sidebar badge. Cached briefly because it renders on every admin
     * page and the answer only moves when somebody books or a day passes.
     */
    private function overdueClients(Request $request): int
    {
        if ($request->user()?->can('client.view') !== true) {
            return 0;
        }

        // The container binding is untyped, so check rather than assume.
        $branch = app()->bound('currentBranch') ? app('currentBranch') : null;
        $branch = $branch instanceof Branch ? $branch : null;

        return Cache::remember(
            'reminders.due.'.($branch === null ? 'all' : $branch->id),
            now()->addMinutes(5),
            fn (): int => app(ReminderService::class)->dueCount($branch),
        );
    }

    /**
     * Payments somebody claimed that nobody has checked yet.
     *
     * Badged because a chair is being held on each one. Not cached: the
     * number is small, the query is indexed, and a stale count on this is
     * worse than a cheap one.
     */
    private function uncheckedPayments(Request $request): int
    {
        if ($request->user()?->can('payment.take') !== true) {
            return 0;
        }

        $branch = app()->bound('currentBranch') ? app('currentBranch') : null;
        $branch = $branch instanceof Branch ? $branch : null;

        return Payment::query()
            ->when($branch !== null, fn ($query) => $query->where('branch_id', $branch->id))
            ->awaitingCheck()
            ->count();
    }

    /**
     * Every permission the admin sidebar asks about, in one place.
     *
     * The sidebar must never offer a page that answers 403, so each entry
     * here is the exact permission the matching route is gated on in
     * routes/web.php, and the answer comes from can() — the same call the
     * middleware makes — rather than from reading the role's permission list.
     *
     * (RolesAndPermissionsSeeder says super-admin holds no permissions
     * because it bypasses every gate. Nothing implements that bypass: there
     * is no Gate::before anywhere, so a super-admin is currently locked out
     * of the admin entirely. Nobody holds the role, so this is a trap rather
     * than a fault, but asking can() is what makes this list correct the day
     * somebody adds the bypass.)
     *
     * @var list<string>
     */
    public const NAV_PERMISSIONS = [
        'appointment.checkin',
        'appointment.view.branch',
        'client.view',
        'payment.take',
        'staff.commission.view',
        'price.view',
        'service.view',
        'plan.manage',
        'loyalty.view',
        'staff.view',
        'review.view',
        'branch.view',
        'report.view.branch',
    ];

    /**
     * @return array<string, bool>
     */
    private function abilities(Request $request): array
    {
        $user = $request->user();

        if ($user === null) {
            return [];
        }

        $abilities = [];

        foreach (self::NAV_PERMISSIONS as $permission) {
            $abilities[$permission] = $user->can($permission);
        }

        return $abilities;
    }

    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $request->user(),
                // Which door "My account" opens. Staff and clients share a
                // users table, so the header cannot work it out on its own.
                'is_staff' => $request->user()?->isStaff() ?? false,
                // What the sidebar is allowed to show them.
                'can' => $this->abilities($request),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            'counts' => [
                'reminders' => $this->overdueClients($request),
                'till' => $this->uncheckedPayments($request),
            ],
        ];
    }
}
