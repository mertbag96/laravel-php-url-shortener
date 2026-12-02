<?php

namespace Database\Seeders;

use App\Models\Click;
use App\Models\Link;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        Link::factory(15)->create()->each(function (Link $link): void {
            Click::factory(fake()->numberBetween(0, 40))->for($link)->create();
        });
    }
}
