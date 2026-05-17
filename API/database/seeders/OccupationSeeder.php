<?php

namespace Database\Seeders;

use App\Models\Occupation;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class OccupationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $insert = [
            [
                'name_kh' => 'អ្នកលក់ដូរ',
                'name_en' => 'General merchant'
            ],
            [
                'name_kh' => 'អ្នកលក់បន្លែ',
                'name_en' => 'Vegetable vendor'
            ],
            [
                'name_kh' => 'អ្នកលក់បាយម្ហូប',
                'name_en' => 'Food vendor'
            ],
            [
                'name_kh' => 'អ្នកលក់ខោអាវ',
                'name_en' => 'Clothing vendor'
            ],
            [
                'name_kh' => 'អ្នកលក់គ្រឿងសំអាង',
                'name_en' => 'Cosmetics vendor'
            ],
            [
                'name_kh' => 'អ្នកលក់តាមផ្លូវ',
                'name_en' => 'Street vendor'
            ],
            [
                'name_kh' => 'អ្នកលក់រាយ',
                'name_en' => 'Retailer'
            ],
            [
                'name_kh' => 'មេផ្ទះ',
                'name_en' => 'Homemaker'
            ],
            [
                'name_kh' => 'កសិករ',
                'name_en' => 'Farmer'
            ],
            [
                'name_kh' => 'គ្រូបង្រៀន',
                'name_en' => 'Teacher'
            ],
            [
                'name_kh' => 'គ្រូបង្រៀនភាសា',
                'name_en' => 'Language teacher'
            ],
            [
                'name_kh' => 'ពេទ្យសត្វ',
                'name_en' => 'Veterinarian'
            ],
            [

                'name_kh' => 'គ្រូពេទ្យ',
                'name_en' => 'Doctor'
            ],
            [
                'name_kh' => 'មន្ត្រីរាជការ',
                'name_en' => 'Government official'
            ],
            [
                'name_kh' => 'ទិញលក់អេតចាយ',
                'name_en' => 'Wholesaler'
            ],
            [
                'name_kh' => 'ជាងម៉ូតូ',
                'name_en' => 'Motorcycle mechanic'
            ],
            [
                'name_kh' => 'ជាងឡាន',
                'name_en' => 'Car mechanic'
            ],
            [
                'name_kh' => 'ជាងគ្រឿងអេឡិចត្រនិច',
                'name_en' => 'Electronics technician'
            ],
            [
                'name_kh' => 'អ្នកធ្វើសំណង់',
                'name_en' => 'Construction worker'
            ],
            [
                'name_kh' => 'អ្នកធ្វើការរោងចក្រ',
                'name_en' => 'Factory worker'
            ],
            [
                'name_kh' => 'អ្នកស៊ីឈ្នួល',
                'name_en' => 'Day laborer'
            ],
            [
                'name_kh' => 'ក្រុមតន្ត្រី',
                'name_en' => 'Musician'
            ],
            [
                'name_kh' => 'ចុងភៅ',
                'name_en' => 'Chef'
            ],
            [
                'name_kh' => 'បុគ្គលិកក្រុមហ៊ុន',
                'name_en' => 'Company employee'
            ],
            [
                'name_kh' => 'អ្នករចនាម៉ូដ',
                'name_en' => 'Fashion designer'
            ],
            [
                'name_kh' => 'ជាងកាត់សក់',
                'name_en' => 'Barber/Hairdresser'
            ],
            [
                'name_kh' => 'អ្នកសរសេរកម្មវិធី',
                'name_en' => 'Software developer'
            ],
            [
                'name_kh' => 'អ្នកជំនួញ',
                'name_en' => 'Business owner'
            ],
            [
                'name_kh' => 'អ្នកបើកបរតាក់ស៊ី',
                'name_en' => 'Taxi driver'
            ],
            [
                'name_kh' => 'អ្នកថតរូប',
                'name_en' => 'Photographer'
            ],
            [
                'name_kh' => 'អ្នកនេសាទ',
                'name_en' => 'Fisherman'
            ],
            [
                'name_kh' => 'អ្នកគណនេយ្យ',
                'name_en' => 'Accountant'
            ],
            [
                'name_kh' => 'អ្នកបម្រើភ្ញៀវ',
                'name_en' => 'Waiter/Waitress'
            ],

        ];

        foreach ($insert as $key => $value) {
            Occupation::create($value);
        }
    }
}
