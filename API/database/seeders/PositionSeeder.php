<?php

namespace Database\Seeders;

use App\Models\Position;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class PositionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $positions = [
            [
                'name_kh' => "អ្នកអភិវឌ្ឍន៍កម្មវិធី",
                'name_en' => "Developer",
                'symbol' => "DEV",
                'level' => 70,
                'department_id' => 7,
            ],
            [
                'name_kh' => "ប្រធានក្រុមប្រឹក្សាភិបាល",
                'name_en' => "Chairman of the Board of Directors",
                'symbol' => "CBOD",
                'level' => 109,
                'department_id' => 1,
            ],
            [
                'name_kh' => "ក្រុមប្រឹក្សាភិបាល",
                'name_en' => "Board of Directors",
                'symbol' => "BOD",
                'level' => 101,
                'department_id' => 1,
            ],
            [
                'name_kh' => "នាយកប្រតិបត្តិ",
                'name_en' => "Chief Executive Officer",
                'symbol' => "CEO",
                'level' => 99,
                'department_id' => 1,
            ],
            // Operations
            [
                'name_kh' => "ប្រធាននាយកដ្ឋានប្រតិបត្តិការ",
                'name_en' => "Head of Operations Department",
                'symbol' => "HOD",
                'level' => 89,
                'department_id' => 2,
            ],
            [
                'name_kh' => "ប្រធាននាយកដ្ឋានឥណទា",
                'name_en' => "Head of Credit Department",
                'symbol' => "HCD",
                'level' => 89,
                'department_id' => 2,
            ],
            [
                'name_kh' => "ប្រធានភូមិភាគ",
                'name_en' => "Regional Manager",
                'symbol' => "RM",
                'level' => 49,
                'department_id' => 2,
            ],
            [
                'name_kh' => "ប្រធានសាខា",
                'name_en' => "Branch Manager",
                'symbol' => "BM",
                'level' => 39,
                'department_id' => 2,
            ],
            [
                'name_kh' => "អនុប្រធានសាខា",
                'name_en' => "Deputy Branch Manager",
                'symbol' => "DBM",
                'level' => 32,
                'department_id' => 2,
            ],
            [
                'name_kh' => "ប្រធានសាខាស្ដីទី",
                'name_en' => "Acting Branch Manager",
                'symbol' => "ABM",
                'level' => 31,
                'department_id' => 2,
            ],
            [
                'name_kh' => "ប្រធានមន្រ្ដីឥណទាន",
                'name_en' => "Chief Credit Officer",
                'symbol' => "CCO",
                'level' => 29,
                'department_id' => 2,
                'is_leader' => true
            ],
            // [
            //     'name_kh' => "អនុប្រធានមន្រ្ដីឥណទាន",
            //     'name_en' => "Chief Credit Officer",
            //     'symbol' => "CCO",
            //     'level' => 21,
            //     'department_id' => 2,
            // ],
            [
                'name_kh' => "ប្រធានមន្រ្ដីឥណទានស្ដីទី",
                'name_en' => "Acting Chief Credit Officer",
                'symbol' => "ACCO",
                'level' => 21,
                'department_id' => 2,
            ],
            [
                'name_kh' => "មន្រ្ដីឥណទាន",
                'name_en' => "Credit Officer",
                'symbol' => "CO",
                'level' => 11,
                'department_id' => 2,
                'is_member' => true
            ],
            // Finance
            [
                'name_kh' => "ប្រធាននាយកដ្ឋានហិរញ្ញវត្ថុ",
                'name_en' => "Head of Finance Department",
                'symbol' => "HFD",
                'level' => 89,
                'department_id' => 3,
            ],
            [
                'name_kh' => "ប្រធានបេឡា",
                'name_en' => "Chief Teller",
                'symbol' => "CTLR",
                'level' => 22,
                'department_id' => 3,
            ],
            [
                'name_kh' => "បេឡា",
                'name_en' => "Teller",
                'symbol' => "TLR",
                'level' => 11,
                'department_id' => 3,
            ],
            // Audit
            [
                'name_kh' => "ប្រធាននាយកដ្ឋានសវនកម្ម",
                'name_en' => "Head of Audit Department",
                'symbol' => "HAD",
                'level' => 89,
                'department_id' => 4,
            ],
            [
                'name_kh' => "មន្រ្តីសវនកម្ម",
                'name_en' => "Auditor",
                'symbol' => "AUD",
                'level' => 11,
                'department_id' => 4,
            ],
            // Marketing
            [
                'name_kh' => "ប្រធាននាយកដ្ឋានទីផ្សា",
                'name_en' => "Head of Marketing Department",
                'symbol' => "HMD",
                'level' => 89,
                'department_id' => 5,
            ],
            [
                'name_kh' => "មន្រ្តីផ្នែកទីផ្សា",
                'name_en' => "Marketing Officer",
                'symbol' => "MRKO",
                'level' => 11,
                'department_id' => 5,
            ],
            // Human Resources
            [
                'name_kh' => "ប្រធាននាយកដ្ឋានធនធានមនុស្ស",
                'name_en' => "Head of Human Resources Department",
                'symbol' => "HHRD",
                'level' => 89,
                'department_id' => 6,
            ],
            [
                'name_kh' => "រដ្ឋបាល",
                'name_en' => "Administration",
                'symbol' => "ADM",
                'level' => 11,
                'department_id' => 5,
            ],
            // Information Technology
            [
                'name_kh' => "ប្រធាននាយកដ្ឋានបច្ចេកវិទ្យាពត៍មាន",
                'name_en' => "Head of Information Technology Department",
                'symbol' => "HITD",
                'level' => 89,
                'department_id' => 7,
            ],
            [
                'name_kh' => "ប្រធានបច្ចេកវិទ្យាពត៍មាន",
                'name_en' => "Information Technology Manager",
                'symbol' => "ITM",
                'level' => 32,
                'department_id' => 7,
            ],
            [
                'name_kh' => "អ្នកសម្របសម្រួលប្រព័ន្ធ",
                'name_en' => "System Administrator",
                'symbol' => "SYS",
                'level' => 11,
                'department_id' => 7,
            ],
            // Debt Settlement
            [
                'name_kh' => "ប្រធាននាយកដ្ឋានដោះស្រាយបំណុល",
                'name_en' => "Head of Debt Settlement Department",
                'symbol' => "HDSD",
                'level' => 89,
                'department_id' => 8,
            ],
            [
                'name_kh' => "មន្រ្តីដោះស្រាយបំណុល",
                'name_en' => "Debt Settlement Officer",
                'symbol' => "DSO",
                'level' => 11,
                'department_id' => 8,
            ],
            [
                'name_kh' => "Chief Support",
                'name_en' => "Chief Support",
                'symbol' => "CS",
                'level' => 39,
                'department_id' => 2,
            ],
            [
                'name_kh' => "ប្រធានះស្រាយបំណុល",
                'name_en' => "Debt Settlement Chief",
                'symbol' => "DSជ",
                'level' => 31,
                'department_id' => 8,
            ],
        ];
        foreach ($positions as $item) {
            Position::create($item);
        }
    }
}
