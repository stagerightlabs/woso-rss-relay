<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\Response;
use Relay\Article;
use Relay\Sites\Catalog;
use Relay\Transform\Atom;

class FeedController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(string $site): Response
    {
        $site = Catalog::find(strtolower($site));
        if (!$site) {
            abort(404);
        }

        $articles = Article::where('site', $site->slug())
            ->latest('published_at')
            ->take(20)
            ->get();

        $response = response((new Atom($site, $articles))->__toString(), 200, [
            'Content-Type' => 'text/xml',
        ]);

        // Matches the feed's <updated> value. Removals do not move the newest
        // article date, so this can lag one; the ETag still changes and removals
        // are followed by a cache purge.
        if ($articles->isNotEmpty()) {
            $response->setLastModified($articles->pluck('published_at')->max());
        }

        return $response;
    }
}
