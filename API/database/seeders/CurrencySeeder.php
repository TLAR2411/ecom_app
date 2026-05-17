<?php

namespace Database\Seeders;

use App\Models\Currency;
use Illuminate\Database\Seeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;

class CurrencySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $inserts = [
            [
                'currency_code' => 'KHR',
                'name_kh' => 'រៀល',
                'name_en' => 'Riel',
                'symbol' => '៛',
                'show' => '៛',
                'default' => true,
                'exchange_rate' => 1
            ],
            [
                'currency_code' => 'USD',
                'name_kh' => 'ដុល្លារ',
                'name_en' => 'Dollar',
                'symbol' => '$',
                'show' => '$',
                'exchange_rate' => 4000,
                'is_active' => false
            ],
            // [
            //     'currency_code' => 'THB',
            //     'name_kh' => 'បាត',
            //     'name_en' => 'Baht',
            //     'symbol' => '฿',
            //     'exchange_rate' => 120,
            //     'is_active' => false
            // ],
            // [
            //     'currency_code' => 'CNY',
            //     'name_kh' => 'យន់',
            //     'name_en' => 'Yuan',
            //     'symbol' => '¥',
            //     'exchange_rate' => 559,
            //     'is_active' => false
            // ],
            // [
            //     'currency_code' => 'VND',
            //     'name_kh' => 'ដុង',
            //     'name_en' => 'Dong',
            //     'symbol' => '₫',
            //     'exchange_rate' => 0.15,
            //     'is_active' => false
            // ]
        ];
        foreach ($inserts as $item) {
            Currency::create($item);
        }
    }
}
