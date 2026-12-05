<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Crypt;

class StoreSettings
{
    public const KEY = 'store.checkout';

    public const SMS_RECIPIENTS_KEY = 'store.sms_recipients';

    public const SHOPPING_POLICIES_KEY = 'store.shopping_policies';

    public const LEGACY_DEMO_PHONE = '+12025550123';

    /** @return list<string> */
    public static function adminSmsRecipients(): array
    {
        $encrypted = Setting::read(self::SMS_RECIPIENTS_KEY);

        return $encrypted === null ? [] : Crypt::decrypt($encrypted);
    }

    /** @param list<string> $recipients */
    public static function saveAdminSmsRecipients(array $recipients): void
    {
        Setting::write(self::SMS_RECIPIENTS_KEY, Crypt::encrypt(array_values(array_unique($recipients))));
    }

    /** @return array{shipping_toman: int, card_number: ?string, cardholder: ?string, demo: bool} */
    public static function checkout(): array
    {
        $settings = Setting::read(self::KEY, []);

        return [
            'demo' => (bool) ($settings['demo'] ?? false),
            'shipping_toman' => (int) ($settings['shipping_toman'] ?? 0),
            'card_number' => $settings['card_number'] ?? null,
            'cardholder' => $settings['cardholder'] ?? null,
        ];
    }

    /** @param array{card_number: ?string, cardholder: ?string, demo: bool} $settings */
    public static function acceptsOrders(array $settings): bool
    {
        return (! $settings['demo'] || app()->environment('local'))
            && filled($settings['card_number']) && filled($settings['cardholder']);
    }

    public static function demoMode(): bool
    {
        return app()->environment('local') && self::checkout()['demo'];
    }
}
