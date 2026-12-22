<?php

namespace Database\Seeders;

use App\Models\AutoReply;
use App\Models\AutoReplyKeyword;
use Illuminate\Database\Seeder;

class AutoReplySeeder extends Seeder
{
    public function run(): void
    {
        $replies = [
            [
                'keywords' => ['alamat', 'jam kunjung', 'dimana', 'jam berapa'],
                'response' => 'Alamat kami di jalan sukamulya no 69, dan jam kunjung kami 10:00 sd 22:00',
                'priority' => 10,
                'is_active' => true,
            ],
            [
                'keywords' => ['halo', 'hai', 'pagi', 'siang', 'sore', 'malam', 'admin'],
                'response' => 'Halo! Terima kasih sudah menghubungi CS Sukaasih. Ada yang bisa kami bantu?',
                'priority' => 1,
                'is_active' => true,
            ],
        ];

        foreach ($replies as $replyData) {
            $keywords = $replyData['keywords'];
            unset($replyData['keywords']);

            $reply = AutoReply::query()->updateOrCreate(
                ['response' => $replyData['response']],
                $replyData,
            );

            foreach ($keywords as $keyword) {
                $normalizedKeyword = mb_strtolower(trim($keyword));
                $existingKeyword = $reply->keywords()->where('keyword', $normalizedKeyword)->first();

                if ($existingKeyword !== null) {
                    continue;
                }

                $keywordOwner = AutoReplyKeyword::query()
                    ->where('keyword', $normalizedKeyword)
                    ->first();

                if ($keywordOwner === null) {
                    $reply->keywords()->create(['keyword' => $normalizedKeyword]);
                }
            }
        }
    }
}
