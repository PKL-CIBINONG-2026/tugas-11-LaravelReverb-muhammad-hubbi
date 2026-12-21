<?php

namespace Database\Seeders;

use App\Models\GuestIdentity;
use App\Models\Message;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ChatMockSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $agent = User::query()->where('email', 'agent@sukaasih.test')->firstOrFail();
        $scenarios = [
            ['name' => 'Siti Aminah', 'status' => 'open', 'messages' => [['guest', 'Assalamu’alaikum, saya ingin bertanya tentang panti asuhan.'], ['agent', 'Wa’alaikumsalam. Silakan, Ibu.']], 'minutes_ago' => 12],
            ['name' => 'Budi Santoso', 'status' => 'pending', 'messages' => [['guest', 'Apakah panti menerima kunjungan hari Minggu?']], 'minutes_ago' => 4],
            ['name' => 'Rina Lestari', 'status' => 'closed', 'messages' => [['guest', 'Di mana lokasi panti?'], ['bot', 'Alamat kami di Jalan Sukamulya No. 69.'], ['agent', 'Terima kasih sudah menghubungi kami.']], 'minutes_ago' => 90],
        ];

        foreach ($scenarios as $scenario) {
            $guest = GuestIdentity::query()->firstOrCreate(
                ['guest_name' => $scenario['name']],
                ['uuid' => (string) Str::uuid()],
            );
            $conversation = $guest->conversations()->firstOrCreate(
                ['status' => $scenario['status']],
                [
                    'uuid' => (string) Str::uuid(),
                    'assigned_agent_id' => $scenario['status'] === 'pending' ? null : $agent->id,
                    'assigned_at' => $scenario['status'] === 'pending' ? null : now()->subMinutes($scenario['minutes_ago']),
                    'started_at' => now()->subMinutes($scenario['minutes_ago']),
                    'closed_at' => $scenario['status'] === 'closed' ? now()->subMinutes(30) : null,
                    'closed_by' => $scenario['status'] === 'closed' ? $agent->id : null,
                    'close_reason' => $scenario['status'] === 'closed' ? 'resolved' : null,
                ],
            );

            if ($conversation->messages()->exists()) {
                continue;
            }

            foreach ($scenario['messages'] as $index => [$senderType, $body]) {
                Message::query()->create([
                    'uuid' => (string) Str::uuid(),
                    'conversation_id' => $conversation->id,
                    'sender_type' => $senderType,
                    'sender_id' => $senderType === 'agent' ? $agent->id : null,
                    'sequence' => $index + 1,
                    'message_type' => 'text',
                    'body' => $body,
                ]);
            }
        }
    }
}
