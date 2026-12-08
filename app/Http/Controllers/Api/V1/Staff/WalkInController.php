<?php

namespace App\Http\Controllers\Api\V1\Staff;

use App\Exceptions\SlotTakenException;
use App\Http\Controllers\Controller;
use App\Http\Resources\AppointmentResource;
use App\Models\Branch;
use App\Models\Service;
use App\Models\User;
use App\Services\BookingService;
use App\Services\LoyaltyService;
use App\Support\Phone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Taking someone at the door, from the phone.
 *
 * This is the desk's booking screen, built for one hand: type the number the
 * client reads out, pick them if they are known or leave a name if they are
 * not, choose a cut and a barber, done. It does not reserve a future slot the
 * way the client wizard does — a walk-in is now — so it goes through
 * BookingService::walkIn rather than book().
 */
class WalkInController extends Controller
{
    /**
     * Find a client from a partial name or number, the way reception types it.
     *
     * A barber may look a client up but not read their number, so the phone
     * comes back masked unless the caller holds client.contact.view. That is
     * what stops a shop losing its list when a barber walks.
     */
    public function search(Request $request, LoyaltyService $loyalty): JsonResponse
    {
        abort_unless($request->user()?->can('client.view'), 403);

        $validated = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:40'],
        ]);

        $term = $validated['q'];

        // Stored as E.164 (+263781879820); reception types 0781879820. Match
        // on the national part and let a leading 0 or 263 fall away.
        $digits = ltrim((string) preg_replace('/\D/', '', $term), '0');
        $digits = str_starts_with($digits, '263') ? substr($digits, 3) : $digits;

        $maySeeContact = $request->user()->can('client.contact.view');

        $clients = User::query()
            ->whereHas('clientProfile')
            ->where(function ($query) use ($term, $digits): void {
                $query->where('name', 'like', "%{$term}%");

                if ($digits !== '' && strlen($digits) >= 3) {
                    $query->orWhere('phone', 'like', "%{$digits}%");
                }
            })
            ->with('clientProfile')
            ->limit(8)
            ->get()
            ->map(fn (User $client): array => [
                'id' => $client->ulid,
                'name' => $client->name,
                'phone' => $maySeeContact ? $client->phone : Phone::mask($client->phone),
                'account_number' => $client->clientProfile->account_number,
                'visit_count' => $client->clientProfile->visit_count,
                'last_visit' => $client->clientProfile->last_visit_at?->toDateString(),
                'loyalty' => $loyalty->summaryFor($client),
            ])
            ->all();

        return response()->json(['data' => $clients]);
    }

    /**
     * Put the walk-in in a chair. Either a client already on file, or a fresh
     * name and number; either a named barber, or nobody yet for the first free
     * barber to claim from the diary.
     */
    public function store(Request $request, BookingService $booking): JsonResponse
    {
        abort_unless($request->user()?->can('appointment.create'), 403);

        $branch = $this->branchFor($request);

        $validated = $request->validate([
            'client' => ['nullable', 'string', 'exists:users,ulid'],
            // An existing client's own record is the truth, so their name and
            // number are not accepted here and cannot be overwritten.
            'name' => ['exclude_with:client', 'required_without:client', 'nullable', 'string', 'min:2', 'max:80'],
            'phone' => ['exclude_with:client', 'required_without:client', 'nullable', 'string', 'phone:ZW,mobile'],
            'service_ids' => ['required', 'array', 'min:1', 'max:5'],
            'service_ids.*' => ['string', Rule::exists('services', 'ulid')->whereNull('deleted_at')],
            'staff' => ['nullable', 'string'],
        ], [
            'phone.phone' => 'That does not look like a Zimbabwean mobile number.',
            'name.required_without' => 'Give a name, or pick an existing client.',
            'phone.required_without' => 'Give a number, or pick an existing client.',
        ]);

        if (! empty($validated['client'])) {
            $client = User::query()->where('ulid', $validated['client'])->firstOrFail();
            $name = $client->name;
            $phone = $client->phone;
        } else {
            $name = $validated['name'];
            $phone = $validated['phone'];
        }

        try {
            $appointment = $booking->walkIn($branch, [
                'name' => $name,
                'phone' => $phone,
                'service_ids' => $this->serviceIds($validated['service_ids']),
                'staff_id' => $this->staffId($branch, $validated['staff'] ?? null),
                'source' => 'reception',
                'created_by' => $request->user()->id,
            ]);
        } catch (SlotTakenException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json([
            'data' => new AppointmentResource(
                $appointment->load(['branch', 'staff.staffProfile', 'services', 'client.clientProfile'])
            ),
        ], 201);
    }

    /**
     * Resolve the chosen barber to an id, or null for "anyone". A named barber
     * must actually be a bookable member of this branch: the desk should not be
     * able to hand a cut to someone who does not work here.
     */
    private function staffId(Branch $branch, ?string $staff): ?int
    {
        if ($staff === null || $staff === '' || $staff === 'any') {
            return null;
        }

        $barber = $branch->staff()
            ->where('users.ulid', $staff)
            ->where('users.is_active', true)
            ->whereHas('staffProfile', fn ($query) => $query->where('is_bookable', true))
            ->first();

        abort_if($barber === null, 422, 'That barber is not available at this branch.');

        return (int) $barber->id;
    }

    /**
     * Clients only ever see ULIDs; the sequential id never leaves the server.
     *
     * @param  array<int, string>  $ulids
     * @return list<int>
     */
    private function serviceIds(array $ulids): array
    {
        return array_values(
            Service::query()
                ->whereIn('ulid', $ulids)
                ->pluck('id')
                ->map(fn ($id): int => (int) $id)
                ->all()
        );
    }

    /**
     * The branch this request is acting in, put there by SetPermissionsBranch
     * from the X-Branch-Id header or the user's primary branch.
     */
    private function branchFor(Request $request): Branch
    {
        abort_unless(app()->bound('currentBranch'), 403, 'You are not assigned to a branch.');

        return app('currentBranch');
    }
}
