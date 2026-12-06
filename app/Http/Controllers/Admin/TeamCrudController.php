<?php

namespace App\Http\Controllers\Admin;

use App\Models\Branch;
use App\Models\StaffProfile;
use App\Models\User;
use App\Services\StaffOnboarding;
use App\Support\Phone;
use App\Support\UploadedImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Response;

/**
 * Editing how a barber appears and whether they can be booked.
 *
 * Creating the staff *account* is a separate, more sensitive job: it issues
 * credentials and assigns branch roles. This screen only edits the profile.
 */
class TeamCrudController extends AdminController
{
    /**
     * Roles the browser may hand out. Owner is deliberately absent: granting
     * somebody every branch is rare and sensitive enough to stay on the
     * command line, where it is a deliberate act and not a dropdown.
     *
     * @var array<string, string>
     */
    private const ASSIGNABLE_ROLES = [
        'branch-manager' => 'Branch manager — runs one branch',
        'receptionist' => 'Receptionist — books and takes payment',
        'barber' => 'Barber — cuts and reads their own earnings',
        'aesthetician' => 'Aesthetician — barber plus the skin room',
    ];

    /** Roles that work the admin in a browser and so must have an email. */
    private const BROWSER_ROLES = ['branch-manager', 'receptionist'];

    public function create(Request $request): Response
    {
        abort_unless($request->user()?->can('staff.invite'), 403);

        $branches = $this->reachableBranches($request);

        return inertia('admin/team-new', [
            'branchContext' => $this->branchContext($request),
            'branches' => $branches
                ->map(fn (Branch $branch): array => [
                    'value' => $branch->slug,
                    'label' => $branch->name,
                ])
                ->values()
                ->all(),
            'roles' => collect(self::ASSIGNABLE_ROLES)
                ->map(fn (string $label, string $value): array => [
                    'value' => $value,
                    'label' => $label,
                ])
                ->values()
                ->all(),
            // Shown as the starting figure so a barber's cut is a deliberate
            // number rather than whatever the house happens to default to.
            'defaultCommission' => (float) config('magnetic.commission_rate'),
            'browserRoles' => self::BROWSER_ROLES,
        ]);
    }

    public function store(Request $request, StaffOnboarding $onboarding): RedirectResponse
    {
        abort_unless($request->user()?->can('staff.invite'), 403);

        $needsEmail = in_array($request->input('role'), self::BROWSER_ROLES, true);

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'phone' => ['required', 'string', 'phone:ZW,mobile'],
            'role' => ['required', Rule::in(array_keys(self::ASSIGNABLE_ROLES))],
            'branch' => ['required', 'string', 'exists:branches,slug'],
            'email' => [Rule::requiredIf($needsEmail), 'nullable', 'email', 'max:120'],
            'password' => ['required', 'string', Password::min(12)->letters()->numbers()],
            'commission_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ], [
            'phone.phone' => 'That does not look like a Zimbabwean mobile number.',
            'email.required' => 'This role signs into the admin in a browser, so it needs an email.',
            'password.min' => 'At least 12 characters, with letters and numbers.',
        ]);

        // reachableBranches, not just any slug: a branch manager cannot staff
        // a branch they do not run by posting its slug.
        $branch = $this->reachableBranches($request)->firstWhere('slug', $validated['branch']);

        abort_if($branch === null, 403, 'That is not a branch you can staff.');

        $phone = Phone::normalise($validated['phone']);

        // An email belongs to one person. Catch a clash with somebody on a
        // different number here, so it reads as a field error rather than a
        // database constraint blowing up mid-write.
        if (($validated['email'] ?? null) !== null) {
            // Compared in PHP, not with a SQL "!=", because a row with a null
            // phone would never match that and would slip through to the
            // database constraint.
            $clash = User::query()->where('email', $validated['email'])->first();

            if ($clash !== null && $clash->phone !== $phone) {
                throw ValidationException::withMessages([
                    'email' => "That email already belongs to {$clash->name}.",
                ]);
            }
        }

        $user = $onboarding->onboard($branch, [
            'name' => $validated['name'],
            'phone' => $phone,
            'email' => $validated['email'] ?? null,
            'role' => $validated['role'],
            'password' => $validated['password'],
            'commission_rate' => $validated['commission_rate'] ?? null,
        ]);

        return to_route('admin.team')->with(
            'success',
            "{$user->name} added. They are hidden from the public team page until you add a bio and photo.",
        );
    }

    public function edit(Request $request, StaffProfile $staffProfile): Response
    {
        return inertia('admin/team-form', [
            'branchContext' => $this->branchContext($request),
            'member' => [
                'slug' => $staffProfile->slug,
                'display_name' => $staffProfile->display_name,
                'title' => $staffProfile->title,
                'bio' => $staffProfile->bio,
                'specialities' => $staffProfile->specialities ?? [],
                'instagram_handle' => $staffProfile->instagram_handle,
                'accepts_house_calls' => $staffProfile->accepts_house_calls,
                'is_bookable' => $staffProfile->is_bookable,
                'show_on_site' => $staffProfile->show_on_site,
                'sort_order' => $staffProfile->sort_order,
                'photo_url' => $staffProfile->photo_path
                    ? Storage::url($staffProfile->photo_path)
                    : null,
            ],
        ]);
    }

    public function update(Request $request, StaffProfile $staffProfile): RedirectResponse
    {
        abort_unless($request->user()?->can('staff.update'), 403);

        $validated = $request->validate([
            'display_name' => ['required', 'string', 'min:2', 'max:80'],
            'title' => ['nullable', 'string', 'max:60'],
            'bio' => ['nullable', 'string', 'max:400'],
            'specialities' => ['present', 'array'],
            // Blank rows arrive as null via ConvertEmptyStringsToNull.
            'specialities.*' => ['nullable', 'string', 'max:40'],
            'instagram_handle' => ['nullable', 'string', 'max:40'],
            'accepts_house_calls' => ['required', 'boolean'],
            'is_bookable' => ['required', 'boolean'],
            'show_on_site' => ['required', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:999'],
            'photo' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:6144'],
            'remove_photo' => ['nullable', 'boolean'],
        ]);

        $attributes = [
            'display_name' => $validated['display_name'],
            'title' => $validated['title'] ?? null,
            'bio' => $validated['bio'] ?? null,
            'specialities' => array_values(array_filter(
                $validated['specialities'],
                fn (?string $item): bool => $item !== null && trim($item) !== '',
            )),
            'instagram_handle' => $validated['instagram_handle']
                ? ltrim($validated['instagram_handle'], '@')
                : null,
            'accepts_house_calls' => $validated['accepts_house_calls'],
            'is_bookable' => $validated['is_bookable'],
            'show_on_site' => $validated['show_on_site'],
            'sort_order' => $validated['sort_order'],
        ];

        if ($request->hasFile('photo')) {
            $attributes['photo_path'] = UploadedImage::replace(
                $staffProfile->photo_path,
                $request->file('photo'),
                'team',
            );
        } elseif ($request->boolean('remove_photo')) {
            UploadedImage::forget($staffProfile->photo_path);
            $attributes['photo_path'] = null;
        }

        $staffProfile->update($attributes);

        return to_route('admin.team')->with('success', "{$staffProfile->name()} updated.");
    }
}
