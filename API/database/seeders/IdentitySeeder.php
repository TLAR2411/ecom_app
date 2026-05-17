<?php

namespace Database\Seeders;

use App\Models\Identity;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class IdentitySeeder extends Seeder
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
                'name_kh' => 'លិខិតឆ្លងដែន',
                'name_en' => 'Passport',
            ],
            [
                'name_kh' => 'សៀវភៅគ្រួសារ',
                'name_en' => 'Family book',
            ],
            [
                'name_kh' => 'សំបុត្រកំណើត',
                'name_en' => 'Birth certificate',
            ],
            [
                'name_kh' => 'ប័ណ្ណបើកបរ',
                'name_en' => "Driver's license",
            ],
            [
                'name_kh' => 'សំបុត្រ អាពាហ៍ពិពាហ៍',
                'name_en' => "Wedding certificate",
            ]
        ];

        foreach ($inserts as $item) {
            Identity::create($item);
        }
    }
}
