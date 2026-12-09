<?php

use App\Models\Branch;
use App\Models\BranchSequence;
use App\Models\User;
use App\Services\ClientAccountService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Hash;
use Laravel\Fortify\Features;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::registration());

    $this->seed(RolesAndPermissionsSeeder::class);

    $this->branch = Branch::factory()->create([
        'slug' => 'harare-avenues',
        'code' => 'MB',
        'is_active' => true,
    ]);
    BranchSequence::create(['branch_id' => $this->branch->id, 'last_account_number' => 0]);
});

test('registration screen can be rendered', function () {
    $this->get(route('register'))->assertOk();
});

test('a visitor registers as a client with just a name, number and password', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'Tendai Moyo',
        'phone' => '0781879820',
        'password' => 'cut-and-fade-2026',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect();

    $user = User::query()->where('phone', '+263781879820')->sole();

    expect($user->name)->toBe('Tendai Moyo')
        ->and($user->email)->toBeNull()
        ->and($user->clientProfile)->not->toBeNull()
        ->and($user->isStaff())->toBeFalse();
});

test('an email is optional and stored when given', function () {
    $this->post(route('register.store'), [
        'name' => 'Rue Dube',
        'phone' => '0782000010',
        'email' => 'rue@example.com',
        'password' => 'cut-and-fade-2026',
    ])->assertRedirect();

    expect(User::query()->where('phone', '+263782000010')->sole()->email)
        ->toBe('rue@example.com');
});

test('registering on a number a booking already opened attaches the password and keeps the file', function () {
    // Exactly what a guest booking leaves behind: an account, no password.
    $booked = app(ClientAccountService::class)->register('Tendai Moyo', '0781879820', $this->branch);
    $accountNumber = $booked->clientProfile->account_number;

    $this->post(route('register.store'), [
        'name' => 'Someone Else',
        'phone' => '0781879820',
        'password' => 'cut-and-fade-2026',
    ])->assertRedirect();

    $booked->refresh();

    expect($booked->password)->not->toBeNull()
        ->and(Hash::check('cut-and-fade-2026', $booked->password))->toBeTrue()
        // The shop's name and account number stay; a sign-up does not rename.
        ->and($booked->name)->toBe('Tendai Moyo')
        ->and($booked->clientProfile->account_number)->toBe($accountNumber)
        ->and(User::query()->where('phone', '+263781879820')->count())->toBe(1);
});

test('a number that already has a password is turned away to sign in', function () {
    $client = app(ClientAccountService::class)->register('Tendai Moyo', '0781879820', $this->branch);
    $client->forceFill(['password' => Hash::make('existing-pass')])->save();

    $this->post(route('register.store'), [
        'name' => 'Tendai Moyo',
        'phone' => '0781879820',
        'password' => 'cut-and-fade-2026',
    ])->assertSessionHasErrors('phone');

    $this->assertGuest();
});

test('a number that is not a Zimbabwean mobile is rejected', function () {
    $this->post(route('register.store'), [
        'name' => 'Tendai Moyo',
        'phone' => '12345',
        'password' => 'cut-and-fade-2026',
    ])->assertSessionHasErrors('phone');

    $this->assertGuest();
});
