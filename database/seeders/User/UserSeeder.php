<?php

namespace Database\Seeders\User;

use App\Models\User\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $user = User::create([
            'name' => 'First Last',
//            "username"=>'admin',
            'email' => 'admin@admin.com',
            'email_verified_at' => '2025-07-11 16:34:51',
            'phone' => '01234567891',
            'password' => bcrypt('12345678')
        ]);
        $user->assignRole('admin');
    }
}
