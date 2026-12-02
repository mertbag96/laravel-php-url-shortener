<?php

namespace Database\Factories;

use App\Models\Click;
use App\Models\Link;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Click>
 */
class ClickFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'link_id' => Link::factory(),
            'referrer_host' => fake()->optional(0.7)->randomElement(['google.com', 'x.com', 'news.ycombinator.com', 'reddit.com', 'github.com']),
            'user_agent' => fake()->userAgent(),
            'created_at' => fake()->dateTimeBetween('-6 days'),
        ];
    }
}
