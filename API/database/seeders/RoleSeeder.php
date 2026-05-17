<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $insert = [
            [
                'name' => 'developer',
                'display_name' => 'Developer',
                'symbol' => 'DEV'
            ],
            [
                'name' => 'system-administrator',
                'display_name' => 'System Administrator',
                'symbol' => 'SYS'
            ],
            [
                'name' => 'chief-executive-officer',
                'display_name' => 'អគ្គនាយក',
                'symbol' => 'CEO'
            ],
            [
                'name' => 'board-of-directors',
                'display_name' => 'ក្រុមប្រឹក្សាភិបាល',
                'symbol' => 'BOD'
            ],
            [
                'name' => 'operation-manager',
                'display_name' => 'ប្រធាននាយកដ្ឋានប្រតិបត្តិការ',
                'symbol' => 'COO'
            ],
            [
                'name' => 'chief-financial-Officer',
                'display_name' => 'ប្រធាននាយកដ្ឋានហិរញ្ញវត្ថុ',
                'symbol' => 'CFO'
            ],
            [
                'name' => 'human-resource-manager',
                'display_name' => 'ប្រធាននាយកដ្ឋានធនធានមនុស្ស',
                'symbol' => 'HRM'
            ],
            [
                'name' => 'audit-manager',
                'display_name' => 'ប្រធាននាយកដ្ឋានសវនកម្ម',
                'symbol' => 'AUDM'
            ],
            [
                'name' => 'marketing-manager',
                'display_name' => 'ប្រធាននាយកដ្ឋានទីផ្សារ',
                'symbol' => 'MKTM'
            ],
            [
                'name' => 'invester',
                'display_name' => 'អ្នកវិនិយោគ',
                'symbol' => 'INV'
            ],
            [
                'name' => 'regional-manager',
                'display_name' => 'ប្រធានភូមិភាគ',
                'symbol' => 'RM'
            ],
            [
                'name' => 'branch-manager',
                'display_name' => 'ប្រធានសាខា',
                'symbol' => 'BM'
            ],
            [
                'name' => 'branch-supervisor',
                'display_name' => 'អ្នកមើលការខុសត្រូវក្នុងសាខា',
                'symbol' => 'BS'
            ],
            [
                'name' => 'chief-credit-officer',
                'display_name' => 'ប្រធានមន្ត្រីឥណទាន',
                'symbol' => 'CCO'
            ],
            [
                'name' => 'credit-officer',
                'display_name' => 'មន្ត្រីឥណទាន',
                'symbol' => 'CO',
            ],
            [
                'name' => 'chief-teller',
                'display_name' => 'ប្រធានបេឡា',
                'symbol' => 'CTLR',
            ],
            [
                'name' => 'teller',
                'display_name' => 'បេឡា',
                'symbol' => 'TLR',
            ],
            [
                'name' => 'administration',
                'display_name' => 'រដ្ឋបាល',
                'symbol' => 'ADM'
            ],
            [
                'name' => 'auditor',
                'display_name' => 'មន្រ្តីសវនករ',
                'symbol' => 'AUD'
            ],
            [
                'name' => 'debt-manager',
                'display_name' => 'ប្រធាននាយកដ្ឋានគ្រប់គ្រងបំណុល',
                'symbol' => 'DBTM'
            ],
            [
                'name' => 'debt-officer',
                'display_name' => 'មន្រ្ដីដោះស្រាយបំណុល',
                'symbol' => 'DBTO'
            ]
        ];

        foreach ($insert as $value) {
            Role::create($value);
        }

        $role = Role::where('name', 'developer')->first();
        $role->syncPermissions(Permission::all());
    }
}
