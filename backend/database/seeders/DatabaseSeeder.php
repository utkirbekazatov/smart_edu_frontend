<?php

namespace Database\Seeders;

use App\Models\Center;
use App\Models\Membership;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    // Birinchi markaz va owner, faqat hali owner bo'lmasa
    public function run(): void
    {
        $email = config('services.owner.email');
        $password = config('services.owner.password');
        if (! $email || ! $password || Membership::where('role', 'owner')->exists()) {
            return;
        }
        $user = User::firstOrCreate(['email' => Str::lower($email)], ['name' => 'Owner', 'password' => Hash::make($password)]);
        $center = Center::create(['name' => config('services.owner.center')]);
        Membership::create(['center_id' => $center->id, 'user_id' => $user->id, 'role' => 'owner']);
    }
}
