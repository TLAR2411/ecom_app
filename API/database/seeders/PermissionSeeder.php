<?php

namespace Database\Seeders;

use App\Models\Permission;
use Illuminate\Database\Seeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;

class PermissionSeeder extends Seeder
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
        $this->insert('allow-part', [
            // 'stock',
            // 'dealer',
            'pos',
            // 'loan',
            'accounting',
            // 'hr',
            'admin',
        ], false);

        $this->insert('branches');
        $this->insert('users', [
            'change-active',
            'change-password',
        ]);
        $this->insert('currencies', [
            'change-active',
        ]);

        $this->insert('activity-log');

        $this->insert('positions');
        $this->insert('roles');
        $this->insert('permission');
        $this->insert('villages');
        $this->insert('communes');
        $this->insert('districts');
        $this->insert('provinces');

        $this->insert('departments');
        $this->insert('identities');
        $this->insert('collaterals');
        $this->insert('purposes');
        $this->insert('closed-days');

        $this->insert('account-types');
        $this->insert('chart-accounts');
        $this->insert('journals', [
            'close-entry'
        ]);

        $this->insert('journal-classes');
        $this->insert('people');

        $this->insert('settings', [
            'journal',
            'pos',
            'stock',
            'dealer',
            'stock',
            'all'
        ], false);

        $this->insert('accounting-reports', [
            'balance-sheet-summary',
            'balance-sheet-detail',
            'income-summary',
            'income-detail',
            'expense-summary',
            'expense-detail',
            'profit-and-loss-summary',
            'profit-and-loss-detail',
            'cash-flow-summary',
            'cash-flow-detail',
        ], false);
    }
}
