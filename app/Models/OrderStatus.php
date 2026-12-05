<?php

namespace App\Models;

use Filament\Support\Colors\Color;
use Filament\Support\Contracts\HasColor;

enum OrderStatus: string implements HasColor
{
    case CustomizationReview = 'customization_review';
    case AwaitingReceipt = 'awaiting_receipt';
    case UnderReview = 'under_review';
    case ReceiptRejected = 'receipt_rejected';
    case Approved = 'approved';
    case Preparing = 'preparing';
    case Shipped = 'shipped';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';
    case Expired = 'expired';

    public function label(?string $locale = null): string
    {
        return __('store.status.'.$this->value, locale: $locale);
    }

    public function getColor(): string|array
    {
        return match ($this) {
            self::AwaitingReceipt, self::Expired => 'gray',
            self::CustomizationReview, self::UnderReview => 'warning',
            self::ReceiptRejected, self::Cancelled => 'danger',
            self::Approved, self::Delivered => 'success',
            self::Preparing => 'info',
            self::Shipped => Color::Violet,
        };
    }

    public function acceptsReceipt(): bool
    {
        return $this === self::AwaitingReceipt || $this === self::ReceiptRejected;
    }

    /** @return list<self> */
    public function staffTransitions(): array
    {
        return match ($this) {
            self::CustomizationReview => [self::AwaitingReceipt, self::Cancelled],
            self::AwaitingReceipt, self::ReceiptRejected => [self::Cancelled],
            self::UnderReview => [self::Approved, self::ReceiptRejected, self::Cancelled],
            self::Approved => [self::Preparing],
            self::Preparing => [self::Shipped],
            self::Shipped => [self::Delivered],
            default => [],
        };
    }
}
