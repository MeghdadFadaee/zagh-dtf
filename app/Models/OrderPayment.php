<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderPayment extends Model
{
    public const CARD_TRANSFER = 'card_transfer';

    protected $guarded = ['id'];

    protected $hidden = ['instructions', 'receipt_text', 'receipt_image'];

    protected function casts(): array
    {
        return [
            'instructions' => 'encrypted:array',
            'receipt_text' => 'encrypted',
            'submitted_at' => 'datetime',
        ];
    }
}
