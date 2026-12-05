<?php

namespace App\Http\Controllers\Admin;

use App\Http\Resources\ReviewResource;
use App\Services\AdminMetrics;
use App\Services\ReviewService;
use App\Support\ResourcePayload;
use Illuminate\Http\Request;
use Inertia\Response;

/**
 * The landing screen, which is a different screen depending on who opened it.
 *
 * Everybody on staff lands here, from the owner to a barber, so it cannot be
 * the owner's board for all of them. The branch's whole book, its client
 * count and its booked value are built only for the people whose role already
 * grants them elsewhere; a barber gets their own day instead.
 */
class DashboardController extends AdminController
{
    public function __construct(
        private readonly AdminMetrics $metrics,
        private readonly ReviewService $reviews,
    ) {}

    public function __invoke(Request $request): Response
    {
        $branch = $this->currentBranch($request);
        $user = $request->user();

        // The same question the bookings page asks: may you see the branch's
        // diary at all, or only your own chair?
        $seesBranch = $user?->can('appointment.view.branch') ?? false;
        $seesMoney = $user?->can('report.view.financial') ?? false;

        return inertia('admin/dashboard', [
            'branchContext' => $this->branchContext($request),
            'metrics' => $seesBranch
                ? $this->metrics->forBranch($branch, $seesMoney)
                : null,
            'ownDay' => $seesBranch || $user === null
                ? null
                : $this->metrics->ownDay($user, $branch),
            'recentReviews' => $user?->can('review.view') === true
                ? ResourcePayload::flatten(
                    ReviewResource::collection($this->reviews->published(5))
                )
                : [],
        ]);
    }
}
