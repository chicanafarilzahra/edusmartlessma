<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Database\Seeders\DummyDataSeeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $adminData = [
            'name' => 'Admin SMA',
            'password' => Hash::make('admin12345'),
        ];

        if (Schema::hasColumn('users', 'role')) {
            $adminData['role'] = 'admin';
        }

        if (Schema::hasColumn('users', 'is_verified')) {
            $adminData['is_verified'] = true;
        }
        if (Schema::hasColumn('users', 'profile_photo')) {
            $adminData['profile_photo'] = 'profiles/admin.png';
        }

        User::updateOrCreate(
            ['email' => 'edusmart@gmail.com'],
            $adminData
        );

        $this->call(MateriSeeder::class);
        $this->call(DummyDataSeeder::class);
    }
}
