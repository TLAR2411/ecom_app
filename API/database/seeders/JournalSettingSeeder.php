<?php

namespace Database\Seeders;

use App\Models\JournalSetting;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class JournalSettingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $insert = [
            [
                'name' => 'Cash on hand',
                'key' => 'cash_on_hand',
                'value' => 1100,
                'type' => 'int',
                'scope_type' => 'chart_accounts',
            ],
            [
                'name' => 'Cash in bank',
                'key' => 'cash_in_bank',
                'value' => 1200,
                'type' => 'int',
                'scope_type' => 'chart_accounts',
            ],
            [
                'name' => 'Net income',
                'key' => 'net_income',
                'value' => 3004,
                'type' => 'int',
                'scope_type' => 'chart_accounts',
            ],
            [
                'name' => 'Client Deposit',
                'key' => 'client_deposit',
                'value' => 2003,
            ]
        ];

        foreach ($insert as $iem) {
            JournalSetting::create($iem);
        }
    }
}
