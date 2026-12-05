<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Models\Branch;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia;

/*
 * The sidebar is a promise: every link in it opens. It keeps that promise by
 * gating each item on the same permission its route is gated on, which means
 * three lists have to agree — the `can:` middleware in routes/web.php, the
 * NAV_PERMISSIONS the server resolves and shares, and the strings written
 * into app-sidebar.tsx. These tests are what stop them drifting apart, since
 * nothing else would notice until a barber hit a 403 mid shift.
 */

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $this->branch = Branch::factory()->create();
});

/**
 * @return array<string, string> href => permission, as written in the sidebar
 */
function sidebarItems(): array
{
    $source = file_get_contents(resource_path('js/components/app-sidebar.tsx'));

    expect($source)->not->toBeFalse();

    // Each item is an object literal with an href and, usually, a permission.
    preg_match_all(
        "/href:\s*'([^']+)'(?:[^}]*?permission:\s*'([^']+)')?/s",
        (string) $source,
        $matches,
        PREG_SET_ORDER,
    );

    $items = [];

    foreach ($matches as $match) {
        $items[$match[1]] = $match[2] ?? '';
    }

    return $items;
}

function sidebarStaff(Branch $branch, string $role): User
{
    $user = User::factory()->create();
    $user->branches()->attach($branch, ['is_primary' => true]);

    setPermissionsTeamId($branch->id);
    $user->assignRole($role);
    setPermissionsTeamId(null);

    return $user;
}

it('finds the sidebar items it is about to check', function () {
    // A silent regex miss would turn every test below green for nothing.
    // Fourteen gated admin links, Dashboard, and the footer's site link.
    expect(sidebarItems())->toHaveCount(15);
});

it('gates every sidebar item on the permission its own route is gated on', function () {
    foreach (sidebarItems() as $href => $permission) {
        if (! str_starts_with($href, '/admin/')) {
            continue;
        }

        $route = collect(Route::getRoutes()->getRoutes())
            ->first(fn ($candidate): bool => $candidate->uri() === ltrim($href, '/')
                && in_array('GET', $candidate->methods(), true));

        expect($route)->not->toBeNull("No GET route for the sidebar link {$href}.");

        $gates = collect($route->gatherMiddleware())
            ->filter(fn ($middleware): bool => is_string($middleware)
                && str_starts_with($middleware, 'can:'))
            ->map(fn (string $middleware): string => substr($middleware, 4))
            ->values();

        expect($gates->all())->toBe(
            [$permission],
            "The sidebar gates {$href} on '{$permission}' but the route gates it on "
            .($gates->implode(', ') ?: 'nothing').'.',
        );
    }
});

it('shares every permission the sidebar asks about', function () {
    $asked = collect(sidebarItems())->filter()->values()->unique();

    expect($asked->diff(HandleInertiaRequests::NAV_PERMISSIONS)->all())->toBe(
        [],
        'The sidebar asks about a permission the server does not share, so the item will never show.',
    );
});

it('shares nothing the sidebar or the dashboard does not use', function () {
    // An unused entry is a query per request for nothing.
    $used = collect(sidebarItems())->filter()->values()
        // The dashboard splits on these two rather than on a nav item.
        ->push('appointment.view.branch', 'report.view.branch')
        ->unique();

    expect(collect(HandleInertiaRequests::NAV_PERMISSIONS)->diff($used)->all())->toBe([]);
});

/**
 * The permissions the server shared, keyed by name.
 *
 * Read off the page payload rather than asserted with the fluent path syntax,
 * which reads the dot in `service.view` as nesting.
 *
 * @return array<string, bool>
 */
function sharedAbilities(User $user): array
{
    $page = test()->actingAs($user)->get('/dashboard')->assertOk()->viewData('page');

    return $page['props']['auth']['can'];
}

it('tells an owner they may open everything in the sidebar', function () {
    $can = sharedAbilities(sidebarStaff($this->branch, 'owner'));

    expect(array_keys($can))->toBe(HandleInertiaRequests::NAV_PERMISSIONS)
        ->and(array_filter($can))->toHaveCount(count(HandleInertiaRequests::NAV_PERMISSIONS));
});

it('hides the money and the shop from a barber', function () {
    $can = sharedAbilities(sidebarStaff($this->branch, 'barber'));

    // What a barber does hold: the desk, and the catalogue to read.
    expect($can['appointment.checkin'])->toBeTrue()
        ->and($can['service.view'])->toBeTrue()
        ->and($can['price.view'])->toBeTrue()
        // What they must not be offered.
        ->and($can['payment.take'])->toBeFalse()
        ->and($can['staff.commission.view'])->toBeFalse()
        ->and($can['staff.view'])->toBeFalse()
        ->and($can['branch.view'])->toBeFalse()
        ->and($can['plan.manage'])->toBeFalse()
        ->and($can['review.view'])->toBeFalse()
        ->and($can['appointment.view.branch'])->toBeFalse();
});

it('gives a receptionist the desk without the payroll', function () {
    $can = sharedAbilities(sidebarStaff($this->branch, 'receptionist'));

    expect($can['appointment.checkin'])->toBeTrue()
        ->and($can['payment.take'])->toBeTrue()
        ->and($can['client.view'])->toBeTrue()
        ->and($can['loyalty.view'])->toBeTrue()
        ->and($can['staff.commission.view'])->toBeFalse()
        ->and($can['branch.view'])->toBeFalse()
        ->and($can['plan.manage'])->toBeFalse();
});

it('gives a barber their own day instead of the branch board', function () {
    // The old dashboard handed a barber the branch's whole book: every
    // booking, the client count, and the value of the week's work.
    $this->actingAs(sidebarStaff($this->branch, 'barber'))
        ->get('/dashboard')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('metrics', null)
            ->has('ownDay.bookings')
            ->where('recentReviews', [])
        );
});

it('keeps booked value off a receptionist screen', function () {
    $this->actingAs(sidebarStaff($this->branch, 'receptionist'))
        ->get('/dashboard')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            // They need the counts to work the desk.
            ->has('metrics.today.bookings')
            ->has('metrics.upcoming')
            // They have no business reading the takings off it.
            ->where('metrics.week.value', null)
            ->where('metrics.today.value', null)
        );
});

it('still shows the owner what was booked in money', function () {
    $this->actingAs(sidebarStaff($this->branch, 'owner'))
        ->get('/dashboard')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('metrics.week.value.formatted')
            ->has('ownDay')
            ->where('ownDay', null)
        );
});
