<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            CompanySeeder::class,
            OAtuhSeeder::class,
            PermissionSeeder::class,
            RoleSeeder::class,
            BranchSeeder::class,
            CurrencySeeder::class,
            SettingSeeder::class,

            AddressSeeder::class,
            DepartmentSeeder::class,
            PositionSeeder::class,
            IdentitySeeder::class,
            CollateralSeeder::class,
            ClosedDaySeeder::class,
            UserSeeder::class,

            AccountTypeSeeder::class,
            ChartAccountSeeder::class,
            JournalSettingSeeder::class,

            OccupationSeeder::class,
        ]);
    }
}
