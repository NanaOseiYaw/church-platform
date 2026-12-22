<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Privacy, cookie, terms and giving pages.
 *
 * The wording lives in the Vue pages. This controller passes only the facts
 * that change what those pages must say: which optional services this church
 * has switched on. A policy that names a service the site does not use, or
 * leaves out one it does use, is wrong either way.
 */
class LegalController extends Controller
{
    /**
     * Change this date whenever the wording of any legal page changes.
     * Each page shows it as "Last updated".
     */
    public const UPDATED = '2026-12-22';

    public function privacy(): Response
    {
        return $this->render('Privacy');
    }

    public function cookies(): Response
    {
        return $this->render('Cookies');
    }

    public function terms(): Response
    {
        return $this->render('Terms');
    }

    public function giving(): Response
    {
        return $this->render('Giving');
    }

    private function render(string $page): Response
    {
        $church   = app('church');
        $settings = $church?->settings ?? [];
        $ls       = $settings['livestream'] ?? [];

        return Inertia::render("Public/Legal/{$page}", [
            'updated'  => self::UPDATED,
            'services' => [
                'googleAnalytics' => ! empty($settings['seo']['google_analytics_id']),
                'clarity'         => ! empty($settings['seo']['clarity_id']),
                'stripe'          => ! empty($settings['donations']['stripe_secret_key']),
                'livestream'      => ! empty($ls['embed_url']) || ! empty($ls['stream_url']),
            ],
            // The real cookie name and lifetime, so the cookie policy matches the site.
            'session' => [
                'cookie'  => config('session.cookie'),
                'minutes' => (int) config('session.lifetime'),
            ],
        ]);
    }
}
