<?php

namespace Database\Seeders;

use App\Models\Position;
use App\Models\Role;
use App\Models\User;
use App\Models\UserBranch;
use Illuminate\Database\Seeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $user = User::create([
            'code' => 'HO-000001',
            'branch_id' => 1,
            'name_kh' => 'Admin',
            'name_en' => 'Admin',
            'username' => 'admin',
            'email' => 'admin@admin.com',
            'password' => bcrypt("Admin@168"),
            'is_super' => true,
            'manage_branch' => 3,
            'role_id' => 1,
            'position_id' => Position::where('symbol', 'HITD')->first()->id,
            'join_date' => now(),
        ]);

        $role = Role::find(1);
        $user->addRole($role);

        UserBranch::create([
            'user_id' => $user->id,
            'branch_id' => 1,
        ]);
    }
}
