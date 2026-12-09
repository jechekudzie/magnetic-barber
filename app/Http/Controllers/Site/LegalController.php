<?php

namespace App\Http\Controllers\Site;

use App\Models\LoyaltyRule;
use Illuminate\Http\Request;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * The pages a client is entitled to read before they hand over a phone
 * number, and that the app stores both require before an app collecting
 * personal data may be distributed.
 *
 * Privacy and Terms are rendered as pages so their numbers can be read from
 * the same config and loyalty rule the shop actually enforces — a terms page
 * promising a window the booking service does not honour is worse than none.
 * The full set is also published as branded PDFs under public/legal, which
 * the policies hub lists for reading in the browser or downloading.
 */
class LegalController extends SiteController
{
    /**
     * The downloadable policy set. The keys are the PDF file names under
     * public/legal and the route slugs; the order is the reading order.
     *
     * @var array<string, array{title: string, summary: string}>
     */
    public const DOCUMENTS = [
        'privacy' => [
            'title' => 'Privacy & Data Protection Notice',
            'summary' => 'What we hold about you, who inside the shop can see it, and how to make us delete it.',
        ],
        'terms' => [
            'title' => 'Terms of Use',
            'summary' => 'How booking, cancelling, paying, plans and points work — the whole arrangement.',
        ],
        'cookies' => [
            'title' => 'Cookie Notice',
            'summary' => 'The few cookies we set to keep you signed in. No advertising, no analytics, no tracking.',
        ],
        'payment-terms' => [
            'title' => 'Payment, Fees & Refunds',
            'summary' => 'What you pay and when, the methods we take, and exactly how a refund works.',
        ],
        'data-deletion' => [
            'title' => 'Data Retention & Deletion',
            'summary' => 'How long we keep each kind of record, and how to ask us to delete yours.',
        ],
        'accessibility' => [
            'title' => 'Accessibility Statement',
            'summary' => 'How we build the site and app to be usable by as many people as possible.',
        ],
    ];

    public function privacy(Request $request): Response
    {
        return inertia('site/privacy', [
            'site' => $this->shared($this->currentBranch($request)),
        ]);
    }

    public function terms(Request $request): Response
    {
        $rule = LoyaltyRule::current();

        return inertia('site/terms', [
            'site' => $this->shared($this->currentBranch($request)),
            'cancellation_hours' => (int) config('magnetic.cancellation_hours'),
            'loyalty' => [
                'points_per_visit' => $rule->points_per_visit,
                'threshold' => $rule->redemption_threshold,
                'reward' => $rule->redemptionValue()->toArray(),
                'expiry_months' => $rule->points_expiry_months,
            ],
        ]);
    }

    /**
     * The policy hub: every document, to read in the browser or download.
     */
    public function policies(Request $request): Response
    {
        return inertia('site/policies', [
            'site' => $this->shared($this->currentBranch($request)),
            'documents' => collect(self::DOCUMENTS)
                ->map(fn (array $doc, string $slug): array => [
                    'slug' => $slug,
                    'title' => $doc['title'],
                    'summary' => $doc['summary'],
                    // Read inline from the static file; download forces a save.
                    'view_url' => "/legal/{$slug}.pdf",
                    'download_url' => route('legal.download', $slug),
                ])
                ->values()
                ->all(),
        ]);
    }

    /**
     * Stream a policy PDF as an attachment. The route already constrains the
     * slug to the known set, so there is no user string in the path.
     */
    public function download(string $document): BinaryFileResponse
    {
        abort_unless(array_key_exists($document, self::DOCUMENTS), 404);

        $path = public_path("legal/{$document}.pdf");

        abort_unless(is_file($path), 404);

        return response()->download(
            $path,
            'Magnetic Barbershop — '.self::DOCUMENTS[$document]['title'].'.pdf',
        );
    }
}
