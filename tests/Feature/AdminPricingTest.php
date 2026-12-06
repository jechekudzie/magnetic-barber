<?php

use App\Enums\GenderTag;
use App\Models\Branch;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;

/*
 * The admin price grid reads the way the printed cards do — Men, Ladies,
 * Kids and the skin room — rather than by the service type the booking
 * catalogue files services under.
 */

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $this->branch = Branch::factory()->create();

    $this->owner = User::factory()->create();
    $this->owner->branches()->attach($this->branch, ['is_primary' => true]);

    setPermissionsTeamId($this->branch->id);
    $this->owner->assignRole('owner');
    setPermissionsTeamId(null);
});

it('groups the price list by who the service is for, with the skin room apart', function () {
    Service::factory()->create(['name' => 'Standard Haircut', 'audience' => GenderTag::Men, 'sort_order' => 1]);
    Service::factory()->create(['name' => 'Ladies Cut', 'audience' => GenderTag::Women, 'sort_order' => 2]);
    Service::factory()->create(['name' => 'Kids Haircut', 'audience' => GenderTag::Kids, 'sort_order' => 3]);
    Service::factory()->skin()->create(['name' => 'LED Facial', 'audience' => GenderTag::Women, 'sort_order' => 4]);
    Service::factory()->create(['name' => 'The House Line Up', 'audience' => GenderTag::Unisex, 'sort_order' => 5]);

    $page = $this->actingAs($this->owner)->get('/admin/pricing')->assertOk()->viewData('page');
    $groups = collect($page['props']['categories'])->keyBy('slug');

    expect($groups->keys()->all())->toBe(['men', 'ladies', 'kids', 'med']);

    $names = fn (string $slug): array => collect($groups[$slug]['services'])->pluck('name')->all();

    // A ladies' facial belongs to the skin room, not the ladies' cut list.
    expect($names('med'))->toContain('LED Facial')
        ->and($names('ladies'))->not->toContain('LED Facial');

    // A non-skin unisex service sits on both the men's and the ladies' list,
    // the way it reads on both price cards.
    expect($names('men'))->toContain('Standard Haircut')->toContain('The House Line Up')
        ->and($names('ladies'))->toContain('Ladies Cut')->toContain('The House Line Up')
        ->and($names('kids'))->toBe(['Kids Haircut']);
});
