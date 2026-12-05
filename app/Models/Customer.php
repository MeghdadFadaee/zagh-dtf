<?php

namespace App\Models;

use Database\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Customer extends Authenticatable
{
    /** @use HasFactory<CustomerFactory> */
    use HasFactory;

    protected $fillable = ['phone', 'locale', 'name', 'address'];

    protected $hidden = ['phone', 'address'];

    protected function casts(): array
    {
        return ['address' => 'encrypted:array'];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function supportConversations(): HasMany
    {
        return $this->hasMany(SupportConversation::class);
    }
}
