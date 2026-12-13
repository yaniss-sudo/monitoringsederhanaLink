<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Klien untuk API dasbor WIDS (/api/shop/*). Dipanggil dari server, bukan dari browser pelanggan. */
class WidsClient
{
    private function http(): PendingRequest
    {
        return Http::baseUrl(rtrim((string) config('shop.wids.url'), '/'))
            ->withToken((string) config('shop.wids.key'))
            ->acceptJson()
            ->connectTimeout(3)
            ->timeout((int) config('shop.wids.timeout', 8));
    }

    /**
     * Mengambil daftar node aktif dari server WIDS (di-cache 5 menit).
     *
     * @return array<int, array{code:string, name:string}>
     */
    public function getNodes(): array
    {
        return Cache::remember('wids_active_nodes', now()->addMinutes(5), function () {
            try {
                $res = $this->http()->get('/shop/nodes');

                if ($res->successful()) {
                    $items = $res->json('data') ?? $res->json() ?? [];
                    return is_array($items) ? $items : [];
                }
            } catch (\Throwable $e) {
                report($e);
            }

            return [];
        });
    }

    /**
     * Menerbitkan voucher yang terikat pada node tertentu.
     * Aman dipanggil ulang: WIDS mengembalikan voucher yang sama untuk referensi yang sama.
     *
     * @throws RuntimeException bila WIDS tidak terjangkau atau menolak
     */
    public function issueVoucher(string $reference, int $durationMinutes, ?string $nodeCode = null): string
    {
        try {
            $payload = [
                'reference'        => $reference,
                'duration_minutes' => $durationMinutes,
            ];

            if ($nodeCode !== null && $nodeCode !== '') {
                $payload['node_code'] = $nodeCode;
            }

            $res = $this->http()->post('/shop/vouchers', $payload);
        } catch (\Throwable $e) {
            throw new RuntimeException('Server WIDS tidak dapat dihubungi.');
        }

        if (!$res->successful() || !$res->json('code')) {
            throw new RuntimeException('WIDS menolak permintaan (HTTP ' . $res->status() . ').');
        }

        return (string) $res->json('code');
    }

    /**
     * Status voucher. Mengembalikan null bila kode tidak ditemukan.
     *
     * @return array{code:string,status:string,duration_minutes:int,remaining_seconds:?int,expires_at:?string}|null
     * @throws RuntimeException bila WIDS tidak terjangkau
     */
    public function voucherStatus(string $code): ?array
    {
        try {
            $res = $this->http()->get('/shop/vouchers/' . rawurlencode($code));
        } catch (\Throwable $e) {
            throw new RuntimeException('Server WIDS tidak dapat dihubungi.');
        }

        if ($res->status() === 404) {
            return null;
        }
        if (!$res->successful()) {
            throw new RuntimeException('WIDS menjawab HTTP ' . $res->status() . '.');
        }

        return $res->json();
    }
}
