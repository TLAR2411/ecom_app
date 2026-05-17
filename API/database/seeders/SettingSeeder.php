<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class SettingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $insert = [
            [
                'name' => 'Company Name',
                'key' => 'company_name',
                'value' => 'Kandiev CO.LTD'
            ],
            [
                'name' => 'Company Email',
                'key' => 'company_email',
                'value' => '@kandiev.net'
            ],
            [
                'name' => 'Default Password',
                'key' => 'default_password',
                'value' => '12345678'
            ],
            [
                'name' => 'Default Sub User Password',
                'key' => 'default_sub_user_password',
                'value' => Str::uuid()
            ]
        ];

        foreach ($insert as $key => $value) {
            Setting::create($value);
        }
    }
}
