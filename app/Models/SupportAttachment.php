<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupportAttachment extends Model
{
    public $timestamps = false;

    protected $fillable = ['name', 'path'];

    protected $hidden = ['path'];

    protected function casts(): array
    {
        return ['name' => 'encrypted'];
    }

    public function message(): BelongsTo
    {
        return $this->belongsTo(OrderMessage::class, 'order_message_id');
    }
}
