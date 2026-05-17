<?php

namespace Database\Seeders;

use App\Models\AccountType;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class AccountTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $insert = [
            [
                'name_kh' => 'ទ្រព្យ',
                'name_en' => 'Asset'
            ],
            [
                'name_kh' => 'បំណុល',
                'name_en' => 'Liabilities'
            ],
            [
                'name_kh' => 'ដើមទុន',
                'name_en' => 'Equity'
            ],
            [
                'name_kh' => 'ចំណូល',
                'name_en' => 'Revenue'
            ],
            [
                'name_kh' => 'ចំណាយ',
                'name_en' => 'Expense'
            ],
        ];
        foreach ($insert as $item) {
            AccountType::create($item);
        }
    }
}
