<?php

namespace App\Models;

use App\Support\Format;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class VoucherRequest extends Model
{
    public const STATUS_PENDING  = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'code',
        'user_id',
        'package_id',
        'package_name',
        'unit_price',
        'requested_qty',
        'approved_qty',
        'total_paid',
        'proof_path',
        'status',
        'admin_note',
        'approved_by',
        'approved_at',
    ];

    protected $casts = [
        'unit_price'    => 'integer',
        'requested_qty' => 'integer',
        'approved_qty'  => 'integer',
        'total_paid'    => 'integer',
        'approved_at'   => 'datetime',
    ];

    public static function newCode(): string
    {
        do {
            $code = 'REQ-' . strtoupper(Str::random(8));
        } while (static::where('code', $code)->exists());

        return $code;
    }

    public function cashier()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function package()
    {
        return $this->belongsTo(Package::class);
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function totalPaidLabel(): string
    {
        return Format::rupiah($this->total_paid);
    }
}
