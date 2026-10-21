<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Services\AchievementService;

class AchievementSeeder extends Seeder
{
    public function run(): void
    {
        AchievementService::seedCatalog();
    }
}
