<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

class DonationController extends Controller
{
    /**
     * The fund shown when none have been set up in Settings → Donations.
     *
     * Only one, and deliberately general. The old defaults (a Building Fund "to
     * build a permanent home", a Missions Fund, Benevolence) described projects
     * this church may not have, which is asking for money under a false purpose.
     * Real funds are added by an admin.
     */
    private const DEFAULT_FUNDS = [
        ['id' => 'general', 'name' => 'General giving', 'description' => 'Supports the work of the church.', 'icon' => 'church'],
    ];

    public function __invoke(): Response
    {
        $church           = app('church');
        $donationSettings = $church?->settings['donations'] ?? [];
        $funds            = ($donationSettings['funds'] ?? null) ?: self::DEFAULT_FUNDS; // [] after an admin saves no funds

        return Inertia::render('Public/Donate', [
            'funds'            => $funds,
            'suggestedAmounts' => $donationSettings['suggested_amounts'] ?? [25, 50, 100, 250, 500],
            'stripeEnabled'    => ! empty($donationSettings['stripe_secret_key']),
        ]);
    }
}
