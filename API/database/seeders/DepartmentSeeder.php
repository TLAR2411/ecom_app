<?php

namespace Database\Seeders;

use App\Models\Department;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DepartmentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $departments = [
            // 1
            [
                'name_kh' => "ក្រុមប្រឹក្សាភិបាល",
                'name_en' => "Board of Directors"
            ],
            // 2
            [
                'name_kh' => "នាយកដ្ឋានប្រតិបត្តិការ",
                'name_en' => "Operations Department"
            ],
            // 3
            [
                'name_kh' => "នាយកដ្ឋានហិរញ្ញវត្ថុ",
                'name_en' => "Finance Department"
            ],
            // 4
            [
                'name_kh' => "នាយកដ្ឋានសវនកម្ម",
                'name_en' => "Audit Department"
            ],
            // 5
            [
                'name_kh' => "នាយកដ្ឋានទីផ្សា",
                'name_en' => "Marketing Department"
            ],
            // 6
            [
                'name_kh' => "នាយកដ្ឋានធនធានមនុស្ស",
                'name_en' => "Human Resources Department"
            ],
            // 7
            [
                'name_kh' => "នាយកដ្ឋានបច្ចេកវិទ្យាពត៍មាន",
                'name_en' => "Department of Information Technology"
            ],
            // 8
            [
                'name_kh' => "នាយកដ្ឋានដោះស្រាយបំណុល",
                'name_en' => "Debt Settlement Department"
            ],
        ];
        foreach ($departments as $item) {
            Department::create($item);
        }
    }
}
