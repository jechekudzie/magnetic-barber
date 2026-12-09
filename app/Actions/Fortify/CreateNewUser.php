<?php

namespace App\Actions\Fortify;

use App\Enums\ClientSource;
use App\Models\Branch;
use App\Models\User;
use App\Services\ClientAccountService;
use App\Support\Phone;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;

/**
 * Public registration on the website creates a client, never staff — staff
 * accounts are opened from inside the admin. A client is a user with a client
 * profile and no back-of-house profile, so this mirrors the mobile app's
 * account flow exactly: the phone number is the identity, a booking may have
 * already opened the account without a password, and registering with that
 * same number attaches a password rather than starting a second file so the
 * person's visits and points follow them in.
 */
class CreateNewUser implements CreatesNewUsers
{
    public function __construct(private ClientAccountService $accounts) {}

    /**
     * Validate and create a newly registered client.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'phone' => ['required', 'string', 'phone:ZW,mobile'],
            'email' => ['nullable', 'email', 'max:120'],
            /*
             * The client policy, not the house staff policy: this guards a
             * person's own bookings, not records of other people, so a rule
             * that forces symbols onto somebody booking a haircut buys little
             * and costs the shop support calls.
             */
            'password' => ['required', 'string', Password::min(8)],
        ], [
            'phone.phone' => 'That does not look like a Zimbabwean mobile number.',
        ])->validate();

        $phone = Phone::normalise($input['phone']);
        $existing = User::query()->where('phone', $phone)->first();

        if ($existing?->password !== null) {
            throw ValidationException::withMessages([
                'phone' => 'There is already an account on that number. Sign in instead.',
            ]);
        }

        if (isset($input['email'])) {
            $emailTaken = User::query()
                ->where('email', $input['email'])
                ->when($existing !== null, fn ($query) => $query->whereKeyNot($existing->id))
                ->exists();

            if ($emailTaken) {
                throw ValidationException::withMessages([
                    'email' => 'That email is already on another account.',
                ]);
            }
        }

        return DB::transaction(function () use ($input, $existing, $phone): User {
            // register() finds before it creates, so a number the shop has seen
            // lands on its own record. Keep the name already on file — a sign-up
            // form is not the place to rename an existing client.
            $client = $this->accounts->register(
                $existing?->name ?? $input['name'],
                $phone,
                $this->defaultBranch(),
                ClientSource::Web,
            );

            $client->forceFill(array_filter([
                'password' => $input['password'],
                'email' => $input['email'] ?? null,
            ]))->save();

            return $client;
        });
    }

    private function defaultBranch(): Branch
    {
        return Branch::query()->active()->ordered()->firstOrFail();
    }
}
