<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    /**
     * The NWSL, NC Courage and Gotham parsers stored plain text summaries, so
     * their feeds had no images. Lead each stored summary with the image that
     * opens the article's content.
     */
    public function up(): void
    {
        DB::table('articles')
            ->whereIn('site', ['nwsl', 'nc-courage', 'gotham'])
            ->where('content', 'like', '<p><img %')
            ->get(['id', 'summary', 'content'])
            ->each(function (object $article) {
                $summary = (string) $article->summary;
                if (str_contains($summary, '<img') || !preg_match('~^<p><img [^\n]*?/></p>~', $article->content, $image)) {
                    return;
                }

                $paragraphs = '';
                foreach (preg_split('/\R/u', $summary) ?: [] as $line) {
                    $line = preg_replace('/^[\s\x{200B}\x{FEFF}]+|[\s\x{200B}\x{FEFF}]+$/u', '', $line);
                    if ($line !== '') {
                        $paragraphs .= '<p>' . e($line, false) . "</p>\n";
                    }
                }

                DB::table('articles')->where('id', $article->id)->update([
                    'summary' => "{$image[0]}\n\n{$paragraphs}",
                ]);
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
