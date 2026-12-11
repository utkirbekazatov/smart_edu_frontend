<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['username' => 'azatovutkirbek'],
            ['name' => 'Admin', 'password' => Hash::make('Azatov_1826@')]
        );
    }
}
