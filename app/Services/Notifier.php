<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

/** Notifikasi Telegram ke admin (teks biasa). Gagal kirim tidak boleh mengganggu pesanan. */
class Notifier
{
    public function send(string $text): void
    {
        $token = config('shop.telegram.token');
        $chat  = config('shop.telegram.chat_id');

        if (!$token || !$chat) {
            return;
        }

        try {
            Http::timeout(5)->post("https://api.telegram.org/bot{$token}/sendMessage", [
                'chat_id' => $chat,
                'text'    => $text,
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
