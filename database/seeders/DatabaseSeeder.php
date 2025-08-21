<?php

namespace Database\Seeders;

use App\Models\User;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Database\Seeders\CustomDashboard\Category\CategoriesTableSeeder;
use Database\Seeders\CustomDashboard\Report\ReportsTableSeeder;
use Database\Seeders\CustomDashboard\SubCategory\SubCategoriesTableSeeder;
use Database\Seeders\Thread\DomainSeeder;
use Database\Seeders\Thread\FieldSeeder;
use Database\Seeders\Thread\SubFieldSeeder;
use Database\Seeders\Thread\ThreadReportSeeder;
use Database\Seeders\Thread\ThreadSeeder;
use Database\Seeders\User\PermissionSeeder;
use Database\Seeders\User\RoleSeeder;
use Database\Seeders\User\UserSeeder;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            PermissionSeeder::class,
            RoleSeeder::class,
            UserSeeder::class,

        ]);
    }
}
