<?php

namespace Database\Seeders;

use App\Models\AgentProfile;
use App\Models\AutoReplyRule;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->updateOrCreate(
            ['email' => 'admin@sukaasih.test'],
            ['name' => 'Administrator Sukaasih', 'role' => 'admin', 'is_active' => true, 'password' => 'password'],
        );

        $agent = User::query()->updateOrCreate(
            ['email' => 'agent@sukaasih.test'],
            ['name' => 'Petugas Sukaasih', 'role' => 'agent', 'is_active' => true, 'password' => 'password'],
        );

        AgentProfile::query()->updateOrCreate(
            ['user_id' => $agent->id],
            ['availability_status' => 'available', 'max_active_conversations' => 5],
        );

        $rules = [
            ['name' => 'Informasi Alamat', 'response' => 'Alamat kami di Jalan Sukamulya No. 69.', 'priority' => 10, 'keywords' => ['alamat', 'dimana']],
            ['name' => 'Jam Kunjungan', 'response' => 'Jam kunjungan kami pukul 10:00 sampai 22:00.', 'priority' => 20, 'keywords' => ['jam kunjung', 'jam berapa']],
        ];

        foreach ($rules as $attributes) {
            $rule = AutoReplyRule::query()->updateOrCreate(
                ['name' => $attributes['name']],
                ['response' => $attributes['response'], 'priority' => $attributes['priority'], 'is_active' => true],
            );

            foreach ($attributes['keywords'] as $keyword) {
                $rule->keywords()->updateOrCreate(
                    ['normalized_keyword' => mb_strtolower($keyword)],
                    ['keyword' => $keyword],
                );
            }
        }

        foreach ([
            'welcome_message' => "Halo! Selamat datang di Panti Asuhan Sukaasih.\n\nSilakan sampaikan pertanyaan Anda. Kami siap membantu.",
            'chat_enabled' => true,
            'max_message_length' => 2000,
            'default_max_active_conversations' => 5,
            'guest_session_expiration' => 43200,
        ] as $key => $value) {
            SystemSetting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }
    }
}
