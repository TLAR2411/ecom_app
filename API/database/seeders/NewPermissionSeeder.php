<?php

namespace Database\Seeders;

use App\Models\Permission;
use Illuminate\Database\Seeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;

class NewPermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    private $attributes = [
        'view',
        'add',
        'edit',
        'delete',
        'force-delete',
        'restore',
    ];

    private function insert($group, $attribute = null, $isAttribute = true)
    {
        // If $attribute is not null, merge it with the default $this->attribute
        if (!is_null($attribute)) {
            $attribute = array_unique(array_merge(($isAttribute == true ? $this->attributes : []), $attribute));
        } else {
            $attribute = ($isAttribute == true ? $this->attributes : []);
        }

        foreach ($attribute as $item) {
            Permission::create([
                'name' => $item . '-' . $group,
                'group' => $group,
                'display_name' => $item  // Optionally, capitalize the first letter for display
            ]);
        }
    }

    public function run(): void
    {
        $this->insert('follow-up-loans', [
            'summary'
        ]);
//        $this->insert('clients', [
////            'loan-portfolio',
////        'loan-disbursement'
////            'black-list'
//        ], false);

//        $this->insert('loan-reports', [
////            'loan-portfolio',
////            'loan-disbursement',
//            'loan-repayment-status'
//        ], false);

//        $this->insert('clients', [
//            'uncheck-black-list'
//        ], false);

    }
}
