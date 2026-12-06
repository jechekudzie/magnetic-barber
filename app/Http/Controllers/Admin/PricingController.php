<?php

namespace App\Http\Controllers\Admin;

use App\Enums\GenderTag;
use App\Models\Service;
use App\Support\Money;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;

/**
 * The per branch price grid. This is the screen an owner actually uses, so it
 * shows every active service including the ones this branch does not price
 * yet, rather than hiding them.
 */
class PricingController extends AdminController
{
    public function index(Request $request): Response
    {
        $branch = $this->currentBranch($request);

        $services = Service::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->with(['branches' => fn ($q) => $q->whereKey($branch?->id)])
            ->get();

        return inertia('admin/pricing', [
            'branchContext' => $this->branchContext($request),
            // Grouped the way the price cards read — who the service is for,
            // with the skin room on its own — rather than by the service type
            // the booking catalogue files them under. A unisex cut sits on
            // both the men's and the ladies' list, as it does on the card.
            'categories' => $this->groupByAudience($services),
            'currency' => config('magnetic.default_currency'),
        ]);
    }

    /**
     * Prices arrive from the form in whole currency units because that is what
     * a person types. They are stored as integer cents.
     */
    public function update(Request $request, Service $service): RedirectResponse
    {
        $branch = $this->currentBranch($request);

        abort_if($branch === null, 403, 'No branch selected.');

        $validated = $request->validate([
            'price' => ['required', 'numeric', 'min:0', 'max:100000'],
            'duration_minutes' => ['required', 'integer', 'min:5', 'max:480'],
            'is_active' => ['required', 'boolean'],
        ]);

        $money = Money::of($validated['price'], config('magnetic.default_currency'));

        $branch->services()->syncWithoutDetaching([
            $service->id => [
                'price_cents' => $money->cents,
                'currency' => $money->currency,
                'duration_minutes' => $validated['duration_minutes'],
                'is_active' => $validated['is_active'],
            ],
        ]);

        // The pivot is not a model save, so the catalog cache is bumped here.
        $service->touch();

        return back()->with('success', "{$service->name} updated.");
    }

    /**
     * The four lists the shop actually prices against: Men, Ladies, Kids and
     * the skin room. Skin work is pulled out first so a men's or ladies'
     * facial shows under Med rather than twice; a non-skin unisex service
     * deliberately appears on both the men's and the ladies' list.
     *
     * @param  Collection<int, Service>  $services
     * @return list<array<string, mixed>>
     */
    private function groupByAudience($services): array
    {
        $groups = [
            ['name' => 'Men', 'slug' => 'men', 'audiences' => [GenderTag::Men, GenderTag::Unisex]],
            ['name' => 'Ladies', 'slug' => 'ladies', 'audiences' => [GenderTag::Women, GenderTag::Unisex]],
            ['name' => 'Kids', 'slug' => 'kids', 'audiences' => [GenderTag::Kids]],
        ];

        $lists = [];

        foreach ($groups as $group) {
            $rows = $services
                ->filter(fn (Service $service): bool => ! $service->is_skin_service
                    && in_array($service->audience, $group['audiences'], true))
                ->map(fn (Service $service): array => $this->row($service))
                ->values()
                ->all();

            if ($rows !== []) {
                $lists[] = ['id' => $group['slug'], 'name' => $group['name'], 'slug' => $group['slug'], 'services' => $rows];
            }
        }

        $med = $services
            ->filter(fn (Service $service): bool => $service->is_skin_service)
            ->map(fn (Service $service): array => $this->row($service))
            ->values()
            ->all();

        if ($med !== []) {
            $lists[] = ['id' => 'med', 'name' => 'Med spa', 'slug' => 'med', 'services' => $med];
        }

        return $lists;
    }

    /**
     * @return array<string, mixed>
     */
    private function row(Service $service): array
    {
        $price = $service->priceForLoadedBranch();
        $pivot = $service->branches->first()?->getAttribute('pivot');

        return [
            'id' => $service->id,
            'slug' => $service->slug,
            'name' => $service->name,
            'description' => $service->description,
            'is_priced' => $price !== null,
            'price' => $price?->toArray(),
            'price_amount' => $price?->amount() ?? 0,
            'duration_minutes' => $service->durationForLoadedBranch(),
            'default_duration_minutes' => $service->default_duration_minutes,
            'is_active' => (bool) ($pivot?->getAttribute('is_active') ?? false),
            'requires_patch_test' => $service->requires_patch_test,
            'is_skin_service' => $service->is_skin_service,
        ];
    }
}
