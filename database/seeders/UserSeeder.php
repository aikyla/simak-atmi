<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run()
    {
        DB::table('users')->updateOrInsert(
            ['username' => 'admin123'],
            [
                'nama'       => 'admin',
                'sandi'      => Hash::make('adm123'),
                'peran'      => 'Admin',
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
    }
}