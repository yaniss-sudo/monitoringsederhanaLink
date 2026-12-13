<?php

namespace App\Models;

use App\Support\Format;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Order extends Model
{
    public const PENDING  = 'pending';
    public const PAID     = 'paid';
    public const REJECTED = 'rejected';

    protected $fillable = [
        'code', 'gateway_trx_id', 'gateway_pay_url',
        'package_id', 'package_name', 'duration_minutes', 'price',
        'node_code', 'node_name',
        'customer_name', 'customer_phone', 'status', 'processed_by',
        'voucher_code', 'voucher_error', 'paid_at',
    ];

    protected $casts = [
        'duration_minutes' => 'integer',
        'price'            => 'integer',
        'paid_at'          => 'datetime',
    ];

    /** Kode acak 12 karakter: cukup panjang agar tidak bisa ditebak (kode ini membuka halaman voucher). */
    public static function newCode(): string
    {
        do {
            $code = strtoupper(Str::random(12));
        } while (static::where('code', $code)->exists());

        return $code;
    }

    public function processor()
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function durationLabel(): string
    {
        return Format::duration($this->duration_minutes);
    }

    public function priceLabel(): string
    {
        return Format::rupiah($this->price);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::PENDING  => 'Menunggu pembayaran',
            self::PAID     => $this->voucher_code ? 'Lunas' : 'Lunas, voucher diproses',
            self::REJECTED => 'Ditolak',
            default        => $this->status,
        };
    }
}
