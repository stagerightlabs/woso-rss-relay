<?php

declare(strict_types=1);

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Relay\Article;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\Relay\Article>
 */
class ArticleFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<Article>
     */
    protected $model = Article::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $key = $this->faker->unique()->slug();

        return [
            'site' => 'portland-thorns',
            'key' => $key,
            'title' => $this->faker->sentence(),
            'link' => "https://www.thorns.com/news/{$key}",
            'author' => 'Portland Thorns',
            'summary' => '<p>' . $this->faker->paragraph() . '</p>',
            'published_at' => now()->subDays(3),
        ];
    }
}
