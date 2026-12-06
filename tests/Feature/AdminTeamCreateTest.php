<?php

use App\Models\Branch;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Hash;

/*
 * The browser door onto staff creation. The SSH command magnetic:staff and
 * this screen share one write (App\Services\StaffOnboarding), so the account,
 * the branch role and the profile all come out the same whichever door was
 * used. These tests pin the things the screen adds on top: permission gating,
 * the role allow-list, and the per-barber commission rate.
 */

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $this->branch = Branch::factory()->create(['slug' => 'harare-avenues']);

    $this->owner = User::factory()->create();
    $this->owner->branches()->attach($this->branch, ['is_primary' => true]);

    setPermissionsTeamId($this->branch->id);
    $this->owner->assignRole('owner');
    setPermissionsTeamId(null);
});

function asBarber(Branch $branch): User
{
    $barber = User::factory()->create();
    $barber->branches()->attach($branch, ['is_primary' => true]);

    setPermissionsTeamId($branch->id);
    $barber->assignRole('barber');
    setPermissionsTeamId(null);

    return $barber;
}

it('shows the new team member form to someone who may invite', function () {
    $this->actingAs($this->owner)
        ->get('/admin/team/new')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('admin/team-new'));
});

it('creates a barber with a password and a commission rate, no email needed', function () {
    $this->actingAs($this->owner)
        ->post('/admin/team', [
            'name' => 'Blessing Ncube',
            'phone' => '0782000902',
            'role' => 'barber',
            'branch' => 'harare-avenues',
            'password' => 'clippers-and-7-guards',
            'commission_rate' => 30,
        ])
        ->assertRedirect('/admin/team');

    $user = User::query()->where('phone', '+263782000902')->sole();

    expect($user->email)->toBeNull()
        ->and(Hash::check('clippers-and-7-guards', $user->password))->toBeTrue()
        ->and($user->is_active)->toBeTrue()
        ->and((float) $user->branches()->first()->pivot->commission_rate)->toBe(30.0)
        ->and($user->staffProfile->show_on_site)->toBeFalse()
        ->and($user->staffProfile->is_bookable)->toBeTrue();

    setPermissionsTeamId($this->branch->id);
    expect($user->fresh()->hasRole('barber'))->toBeTrue();
    setPermissionsTeamId(null);
});

it('requires an email for a role that works the admin in a browser', function () {
    $this->actingAs($this->owner)
        ->post('/admin/team', [
            'name' => 'Rudo Chikwanha',
            'phone' => '0782000903',
            'role' => 'branch-manager',
            'branch' => 'harare-avenues',
            'password' => 'runs-the-floor-24',
        ])
        ->assertSessionHasErrors('email');

    expect(User::query()->where('phone', '+263782000903')->exists())->toBeFalse();
});

it('refuses an email that already belongs to someone else', function () {
    User::factory()->create(['email' => 'desk@magneticbarber.co.zw']);

    $this->actingAs($this->owner)
        ->post('/admin/team', [
            'name' => 'Farai Sibanda',
            'phone' => '0782000904',
            'email' => 'desk@magneticbarber.co.zw',
            'role' => 'receptionist',
            'branch' => 'harare-avenues',
            'password' => 'keeps-the-queue-7',
        ])
        ->assertSessionHasErrors('email');

    expect(User::query()->where('phone', '+263782000904')->exists())->toBeFalse();
});

it('rejects a password that is too weak', function () {
    $this->actingAs($this->owner)
        ->post('/admin/team', [
            'name' => 'Too Easy',
            'phone' => '0782000905',
            'role' => 'barber',
            'branch' => 'harare-avenues',
            'password' => 'short',
        ])
        ->assertSessionHasErrors('password');

    expect(User::query()->where('phone', '+263782000905')->exists())->toBeFalse();
});

it('will not hand out the owner role from the browser', function () {
    $this->actingAs($this->owner)
        ->post('/admin/team', [
            'name' => 'Would Be Owner',
            'phone' => '0782000906',
            'email' => 'new-owner@magneticbarber.co.zw',
            'role' => 'owner',
            'branch' => 'harare-avenues',
            'password' => 'all-the-branches-9',
        ])
        ->assertSessionHasErrors('role');
});

it('forbids someone without the invite permission', function () {
    $barber = asBarber($this->branch);

    $this->actingAs($barber)->get('/admin/team/new')->assertForbidden();

    $this->actingAs($barber)
        ->post('/admin/team', [
            'name' => 'Whoever',
            'phone' => '0782000907',
            'role' => 'barber',
            'branch' => 'harare-avenues',
            'password' => 'not-allowed-here-12',
        ])
        ->assertForbidden();

    expect(User::query()->where('phone', '+263782000907')->exists())->toBeFalse();
});
