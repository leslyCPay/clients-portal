<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;


class UsersTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {

        $users = [
            [
                'first_name' => 'Lesly',
                'last_name' => 'Barua',
                'email' => 'lbarua@claimpay.net',
                'email_verified_at' => now(),
                'password' => Hash::make('password123'),
                'remember_token' => null,
            ],
            [
                'first_name' => 'Samar',
                'last_name' => 'Chakar',
                'email' => 'sfigueira1@outlook.com',
                'email_verified_at' => now(),
                'password' => Hash::make('password123'),
                'remember_token' => null,
            ]

        ];

        foreach ($users as $user) {
            User::updateOrCreate(['email' => $user['email']], $user);
        }


    }
}
