<?php

namespace Database\Seeders;

use App\Models\Branch;
use Illuminate\Database\Seeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;

class BranchSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
//        $insert = [
//            [
//                'name_kh' => 'ការិយាល័យកណ្តាល',
//                'name_en' => 'Head Office',
//                'symbol' => 'HO',
//                'is_head' => true,
//                'start_date' => now()
//            ],
//            [
//                'name_kh' => 'សាខាបាត់ដំបង',
//                'name_en' => 'Battambang Branch',
//                'symbol' => 'BTB',
//                'start_date' => now()
//            ]
//
//        ];
        $insert = [
            'name_kh' => 'ការិយាល័យកណ្តាល',
            'name_en' => 'Head Office',
            'symbol' => 'HO',
            'is_head' => true,
            'start_date' => now()
        ];


        // $insert = [
        //     [
        //         'name_kh' => 'សាខាបាត់ដំបង',
        //         'name_en' => 'Battambang',
        //         'symbol' => 'BTB',
        //         'region' => 2,
        //         'start_date' => now()
        //     ],
        //     [
        //         'name_kh' => 'សាខាស្រុកអូរជ្រៅ',
        //         'name_en' => 'Ochrov District',
        //         'symbol' => 'OCH',
        //         'is_head' => false,
        //         'region' => 3,
        //         'start_date' => now()
        //     ],
        //     [
        //         'name_kh' => 'សាខាស្រុកមង្គលបូរី',
        //         'name_en' => 'Mongkol Borey District',
        //         'symbol' => 'MKB',
        //         'is_head' => false,
        //         'region' => 3,
        //         'start_date' => now()
        //     ],
        //     [
        //         'name_kh' => 'សាខាស្រុកថ្មពួក',
        //         'name_en' => 'Thma Puok District',
        //         'symbol' => 'TMP',
        //         'is_head' => false,
        //         'region' => 4,
        //         'start_date' => now()
        //     ],
        //     [
        //         'name_kh' => 'សាខាខេត្តកំពង់ចាម',
        //         'name_en' => 'Kampong Cham',
        //         'symbol' => 'KCH',
        //         'is_head' => false,
        //         'region' => 1,
        //         'start_date' => now()
        //     ],
        //     [
        //         'name_kh' => 'សាខាខេត្តពោធិ៍សាត់',
        //         'name_en' => 'Pursat',
        //         'symbol' => 'PST',
        //         'is_head' => false,
        //         'region' => 2,
        //         'start_date' => now()
        //     ],
        //     [
        //         'name_kh' => 'សាខាស្រុកកំពង់ត្រឡាច',
        //         'name_en' => 'Kampong Tralach District',
        //         'symbol' => 'KTL',
        //         'is_head' => false,
        //         'region' => 2,
        //         'start_date' => now()
        //     ],
        //     [
        //         'name_kh' => 'សាខាស្រុកឈូក',
        //         'name_en' => 'Chhouk District',
        //         'symbol' => 'CHK',
        //         'is_head' => false,
        //         'region' => 1,
        //         'start_date' => now()
        //     ],
        //     [
        //         'name_kh' => 'ការិយាល័យកណ្តាល',
        //         'name_en' => 'Head Office',
        //         'symbol' => 'HO',
        //         'is_head' => true,
        //         'region' => 0,
        //         'start_date' => now()
        //     ],
        //     [
        //         'name_kh' => 'សាខាឃុំអង្គតាសោម',
        //         'name_en' => 'Ang Ta Som Commune',
        //         'symbol' => 'ATS',
        //         'is_head' => false,
        //         'region' => 1,
        //         'start_date' => now()
        //     ],
        //     [
        //         'name_kh' => 'សាខាស្រុកថ្មគោល',
        //         'name_en' => 'Thmakol District',
        //         'symbol' => 'TMK',
        //         'is_head' => false,
        //         'region' => 3,
        //         'start_date' => now()
        //     ],
        //     [
        //         'name_kh' => 'សាខាខេត្តសៀមរាប',
        //         'name_en' => 'Siem Reap',
        //         'symbol' => 'SR',
        //         'is_head' => false,
        //         'region' => 4,
        //         'start_date' => now()
        //     ],
        //     [
        //         'name_kh' => 'សាខាខេត្តកំពង់ធំ',
        //         'name_en' => 'Kampong Thom',
        //         'symbol' => 'KPT',
        //         'is_head' => false,
        //         'region' => 4,
        //         'start_date' => now()
        //     ],
        //     [
        //         'name_kh' => 'សាខាខេត្តឧត្តរមានជ័យ',
        //         'name_en' => 'Oddar Meanchey',
        //         'symbol' => 'OMC',
        //         'is_head' => false,
        //         'region' => 4,
        //         'start_date' => now()
        //     ],
        //     [
        //         'name_kh' => 'សាខាស្រុកបវេល',
        //         'name_en' => 'Pavel District',
        //         'symbol' => 'BAL',
        //         'is_head' => false,
        //         'region' => 3,
        //         'start_date' => now()
        //     ],
        //     [
        //         'name_kh' => 'សាខាខេត្តកំពង់ឆ្នាំង',
        //         'name_en' => 'Kampong Chhnang',
        //         'symbol' => 'KHH',
        //         'is_head' => false,
        //         'region' => 2,
        //         'start_date' => now()
        //     ],
        //     [
        //         'name_kh' => 'សាខាប៉ៃលិន',
        //         'name_en' => 'Pailin',
        //         'symbol' => 'PAL',
        //         'is_head' => false,
        //         'region' => 2,
        //         'start_date' => now()
        //     ],
        //     [
        //         'name_kh' => 'សាខាស្រុកសង្កែ',
        //         'name_en' => 'Sangke District',
        //         'symbol' => 'SK',
        //         'is_head' => false,
        //         'region' => 3,
        //         'start_date' => now()
        //     ],
        //     [
        //         'name_kh' => 'សាខាខេត្តស្ទឹងត្រែង',
        //         'name_en' => 'Stung Treng',
        //         'symbol' => 'ST',
        //         'is_head' => false,
        //         'region' => 1,
        //         'start_date' => now()
        //     ],
        //     [
        //         'name_kh' => 'សាខាខេត្តក្រចេះ',
        //         'name_en' => 'Kratie',
        //         'symbol' => 'KRT',
        //         'is_head' => false,
        //         'region' => 1,
        //         'start_date' => now()
        //     ],
        //     [
        //         'name_kh' => 'សាខាខេត្តរតនគីរី',
        //         'name_en' => 'Ratanakiri',
        //         'symbol' => 'RKR',
        //         'is_head' => false,
        //         'region' => 1,
        //         'start_date' => now()
        //     ],
        //     [
        //         'name_kh' => 'សាខាខេត្តមណ្ឌលគីរី',
        //         'name_en' => 'Mondulkiri',
        //         'symbol' => 'MKR',
        //         'is_head' => false,
        //         'region' => 1,
        //         'start_date' => now()
        //     ],
        //     [
        //         'name_kh' => 'សាខាស្រុកអន្លង់វែង',
        //         'name_en' => 'Anlong Veng District',
        //         'symbol' => 'ALV',
        //         'is_head' => false,
        //         'region' => 4,
        //         'start_date' => now()
        //     ],
        //     [
        //         'name_kh' => 'សាខាស្រុកបន្ទាយអំពិល',
        //         'name_en' => 'Banteay Ampil District',
        //         'symbol' => 'BTA',
        //         'is_head' => false,
        //         'region' => 4,
        //         'start_date' => now()
        //     ],
        //     [
        //         'name_kh' => 'សាខាស្រុកភ្នំស្រុក',
        //         'name_en' => 'Phnom Sok District',
        //         'symbol' => 'PSK',
        //         'is_head' => false,
        //         'region' => 3,
        //         'start_date' => now()
        //     ],
        // ];

        foreach ($insert as $branch) {
            Branch::create($branch);
        }
    }
}
