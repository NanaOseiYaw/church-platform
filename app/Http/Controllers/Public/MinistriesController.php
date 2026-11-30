<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Support\Ministries;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Public ministries: the index (/ministries) and one page per ministry
 * (/ministries/{slug}). Youth keeps its own richer page (YouthController).
 * The list is fixed in App\Support\Ministries, not read from Departments.
 */
class MinistriesController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Public/Ministries', [
            'ministries' => Ministries::all(),
        ]);
    }

    public function show(string $slug): Response
    {
        $ministry = Ministries::find($slug);
        abort_if($ministry === null || $slug === 'youth', 404);

        return Inertia::render('Public/MinistryShow', [
            'ministry' => $ministry,
            // The other ministries, to move on to from the bottom of the page.
            'others'   => array_values(array_filter(
                Ministries::all(),
                fn (array $m) => $m['slug'] !== $slug,
            )),
        ]);
    }
}
