<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'admin@betalent.tech'],
            [
                'name' => 'Admin',
                'email' => 'admin@betalent.tech',
                'password' => Hash::make('Admin@123'),
                'role' => 'admin',
            ]
        );

        User::firstOrCreate(
            ['email' => 'manager@betalent.tech'],
            [
                'name' => 'Manager',
                'email' => 'manager@betalent.tech',
                'password' => Hash::make('Manager@123'),
                'role' => 'manager',
            ]
        );

        User::firstOrCreate(
            ['email' => 'finance@betalent.tech'],
            [
                'name' => 'Finance',
                'email' => 'finance@betalent.tech',
                'password' => Hash::make('Finance@123'),
                'role' => 'finance',
            ]
        );

        User::firstOrCreate(
            ['email' => 'user@betalent.tech'],
            [
                'name' => 'User',
                'email' => 'user@betalent.tech',
                'password' => Hash::make('User@123456'),
                'role' => 'user',
            ]
        );
    }
}
