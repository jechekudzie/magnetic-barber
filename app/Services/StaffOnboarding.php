<?php

namespace App\Services;

use App\Enums\EmploymentType;
use App\Models\Branch;
use App\Models\StaffProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Bringing a real staff account into being: the user record, the branch they
 * work at, the role they hold there, and the public profile that trails them.
 *
 * This write lives in exactly one place. The magnetic:staff command (the SSH
 * path) and the admin "new team member" screen both call it, so the two
 * cannot drift the way the diary and the desk once did — whoever adds a step
 * here adds it for both doors at once.
 */
class StaffOnboarding
{
    /**
     * @param array{
     *     name: string,
     *     phone: string,
     *     email: ?string,
     *     role: string,
     *     password: string,
     *     commission_rate?: float|null
     * } $data The phone is already normalised to +263…, the password is still
     *         in the clear, and commission_rate is a percentage (30 for 30%)
     *         or null to leave the branch on the house default.
     */
    public function onboard(Branch $branch, array $data): User
    {
        return DB::transaction(function () use ($branch, $data): User {
            // Matched on the phone: the same number twice is a promotion or a
            // second branch for one person, never a duplicate account.
            $user = User::firstOrNew(['phone' => $data['phone']]);

            $user->name = $data['name'];
            $user->email = $data['email'];
            $user->email_verified_at = $data['email'] !== null ? now() : null;
            $user->phone_verified_at = now();
            $user->is_active = true;
            $user->password = Hash::make($data['password']);
            $user->save();

            $pivot = [
                'employment_type' => EmploymentType::Employed->value,
                'currency' => config('magnetic.default_currency'),
                'is_primary' => $user->branches()->count() === 0,
                'starts_on' => now()->toDateString(),
            ];

            // Only touch the rate when one was given. Left out, an existing
            // barber keeps whatever override they already had rather than
            // having it silently reset to the house default.
            if (($data['commission_rate'] ?? null) !== null) {
                $pivot['commission_rate'] = $data['commission_rate'];
            }

            $user->branches()->syncWithoutDetaching([$branch->id => $pivot]);

            // Roles are global rows; the branch travels on the assignment.
            setPermissionsTeamId($branch->id);
            $user->assignRole($data['role']);
            setPermissionsTeamId(null);

            StaffProfile::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'slug' => Str::slug($data['name']).'-'.Str::lower(Str::random(4)),
                    'display_name' => $data['name'],
                    'is_bookable' => in_array($data['role'], ['barber', 'aesthetician'], true),
                    // New staff stay off the public page until someone has
                    // written their bio and added a photo.
                    'show_on_site' => false,
                ],
            );

            return $user;
        });
    }
}
