<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'player@apexgrid.test'],
            [
                'name' => 'Apex Player (Demo)',
                'password' => bcrypt('password'),
            ]
        );

        User::firstOrCreate(
            ['email' => 'admin@apexgrid.test'],
            [
                'name' => 'Apex Admin',
                'password' => bcrypt('password'),
            ]
        );
    }
}
