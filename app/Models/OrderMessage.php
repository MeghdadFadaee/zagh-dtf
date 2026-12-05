<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrderMessage extends Model
{
    protected $guarded = ['id'];

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(SupportConversation::class, 'support_conversation_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(SupportAttachment::class)->orderBy('id');
    }

    protected function casts(): array
    {
        return ['from_staff' => 'boolean', 'body' => 'encrypted'];
    }
}
