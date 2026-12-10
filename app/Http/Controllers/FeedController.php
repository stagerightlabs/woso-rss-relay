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

        return response((new Atom($site, $articles))->__toString(), 200, [
            'Content-Type' => 'text/xml',
        ]);
    }
}
