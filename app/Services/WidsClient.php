<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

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
     * Mengambil daftar node aktif dari server WIDS.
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
     * Memverifikasi akun Admin Pengelola wids-shop ke server WIDS Master (port 8000).
     *
     * @return array{name:string, email:string, phone:?string}|null
     * @throws RuntimeException
     */
    public function verifyShopAdminLogin(string $email, string $password): ?array
    {
        try {
            $res = $this->http()->post('/shop/admins/login', [
                'email'    => $email,
                'password' => $password,
            ]);
        } catch (\Throwable $e) {
            return null; // Fallback ke akun lokal jika WIDS sedang tidak terjangkau
        }

        if ($res->status() === 404) {
            return null;
        }

        if (!$res->successful()) {
            throw new RuntimeException($res->json('message') ?? 'Login Admin Pengelola ditolak oleh WIDS Master.');
        }

        return $res->json('admin') ?? $res->json();
    }

    /**
     * Mengirim pendaftaran mitra kasir baru ke WIDS Master (port 8000).
     */
    public function syncCashier(array $payload): void
    {
        try {
            $this->http()->post('/shop/cashiers/sync', $payload);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /**
     * Mengirim salinan nota (grosir maupun ritel) ke Buku Besar WIDS Master (port 8000).
     */
    public function sendInvoice(array $payload): void
    {
        try {
            $this->http()->post('/shop/invoices', $payload);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /**
     * Menerbitkan voucher yang terikat pada node tertentu.
     *
     * @throws RuntimeException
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
     * Status voucher dari WIDS.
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
