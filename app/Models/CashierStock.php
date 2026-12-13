<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CashierStock extends Model
{
    protected $fillable = [
        'user_id',
        'package_id',
        'remaining_qty',
    ];

    protected $casts = [
        'remaining_qty' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function package()
    {
        return $this->belongsTo(Package::class);
    }
}
