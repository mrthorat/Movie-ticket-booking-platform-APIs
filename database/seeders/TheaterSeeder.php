<?php

namespace Database\Seeders;

use App\Models\Theater;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class TheaterSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Production theaters are created by admins; the factory also needs Faker, a dev-only package.
        if (app()->isProduction()) {
            return;
        }

        Theater::factory()->count(20)->create();
    }
}
