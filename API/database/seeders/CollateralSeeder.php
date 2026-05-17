<?php

namespace Database\Seeders;

use App\Models\Collateral;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CollateralSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $inserts = [
            [
                'name_kh' => 'អត្តសញ្ញាណប័ណ្ណ',
                'name_en' => 'Identity card',
            ],
            [
                'name_kh' => 'ម៉ូតូ',
                'name_en' => 'Moto',
            ],
            [
                'name_kh' => 'ឡាន',
                'name_en' => 'Car',
            ],
            [
                'name_kh' => 'គ្រឿងអលង្ការ',
                'name_en' => 'Jewelry',
            ],
            [
                'name_kh' => 'គ្រឿងសង្ហារឹម',
                'name_en' => 'Furniture',
            ],
        ];

        foreach ($inserts as $item) {
            Collateral::create($item);
        }
    }
}
