<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class Collection extends LocalizedContent
{
    public const COVER_DIRECTORY = 'collection-covers';

    protected function casts(): array
    {
        return [...parent::casts(), 'price_toman' => 'integer', 'stock' => 'integer'];
    }

    public function isForSale(): bool
    {
        return $this->published_at?->lte(now()) === true && $this->price_toman > 0;
    }

    public function designs(): HasMany
    {
        return $this->hasMany(Design::class);
    }

    public function coverUrl(bool $preview = false, bool $absolute = true): ?string
    {
        if (! $this->cover) {
            return null;
        }

        if (! str_starts_with($this->cover, self::COVER_DIRECTORY.'/')) {
            return $absolute ? asset($this->cover) : '/'.ltrim($this->cover, '/');
        }

        return route($preview ? 'studio.collection-cover' : 'collection.cover', [
            'id' => $this->id,
            'file' => basename($this->cover),
        ], absolute: $absolute);
    }
}
