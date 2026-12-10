<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Services\CatalogPayload;
use Illuminate\Http\JsonResponse;

class BranchController extends Controller
{
    public function __construct(private readonly CatalogPayload $payload) {}

    public function index(): JsonResponse
    {
        return response()->json(['data' => $this->payload->branches()]);
    }

    public function show(Branch $branch): JsonResponse
    {
        return response()->json([
            'data' => $this->payload->branch($branch),
            'meta' => ['team' => $this->payload->team($branch)],
        ]);
    }

    /**
     * The price list for one branch. Price and duration come from the pivot,
     * so this is the only endpoint that can answer "what does a fade cost".
     */
    public function services(Branch $branch): JsonResponse
    {
        return response()->json([
            'data' => $this->payload->priceList($branch),
            'meta' => [
                'branch' => $this->payload->branch($branch),
                'currency' => config('magnetic.default_currency'),
            ],
        ]);
    }

    /**
     * The house-call card: its own menu and prices, all in. Empty when the
     * branch does not do house calls.
     */
    public function houseCallServices(Branch $branch): JsonResponse
    {
        return response()->json([
            'data' => $branch->house_call_enabled ? $this->payload->houseCallMenu($branch) : [],
            'meta' => ['currency' => config('magnetic.default_currency')],
        ]);
    }
}
