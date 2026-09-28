<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run()
    {

        $sudahAda = DB::table('users')->where('username', 'admin123')->exists();

        if ($sudahAda) {
            $this->command?->info('User admin123 sudah ada, tidak diubah.');
            return;
        }

        DB::table('users')->insert([
            'username'   => 'admin123',
            'nama'       => 'admin',
            'sandi'      => Hash::make('adm123'),
            'peran'      => 'Admin',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}