<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    /**
     * Point stored NWSL articles at the image host, as the image proxy on
     * www.nwslsoccer.com now refuses requests.
     */
    public function up(): void
    {
        $proxy = '~https://www\.nwslsoccer\.com/_next/image\?url=https%3A%2F%2Fimages\.nwslsoccer\.com%2Fimage%2Fprivate%2Ft_ratio21_9-size60%2Fprd%2F([^&"/]+)&w=1920&q=75~';

        DB::table('articles')
            ->where('site', 'nwsl')
            ->where('content', 'like', '%/_next/image%')
            ->get(['id', 'content'])
            ->each(function (object $article) use ($proxy) {
                DB::table('articles')->where('id', $article->id)->update([
                    'content' => preg_replace($proxy, 'https://images.nwslsoccer.com/image/private/t_ratio21_9-size60/prd/$1', $article->content),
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
