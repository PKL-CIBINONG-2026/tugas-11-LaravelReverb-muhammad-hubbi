<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'agent@sukaasih.test'],
            ['name' => 'Agent CS', 'password' => bcrypt('password')],
        );

        $this->call(AutoReplySeeder::class);

    }
}
