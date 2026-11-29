<?php

namespace App\Support;

class SocialLinks
{
    public const ICON_DIRECTORY = 'social-icons';

    public const PLATFORMS = [
        'instagram' => ['https://www.instagram.com/', '/\A@?(?=.*[a-z0-9_])[a-z0-9_.]{1,30}\z/i'],
        'telegram' => ['https://t.me/', '/\A@?[a-z0-9_]{1,32}\z/i'],
        'discord' => ['https://discord.gg/', '/\A[a-z0-9-]+\z/i'],
        'youtube' => ['https://www.youtube.com/@', '/\A@?(?=.*[\p{L}\p{N}])[\p{L}\p{M}\p{N}_.\-·]+\z/u'],
        'tiktok' => ['https://www.tiktok.com/@', '/\A@?(?=.*[a-z0-9_])[a-z0-9_.]+\z/i'],
        'facebook' => ['https://www.facebook.com/', '/\A@?(?=.*[a-z0-9])[a-z0-9.]+\z/i'],
        'x' => ['https://x.com/', '/\A@?[a-z0-9_]{1,15}\z/i'],
        'whatsapp' => ['https://wa.me/', '/\A\+?[1-9][0-9]{6,14}\z/'],
    ];

    /** @return list<array{label: string, url: string, platform?: string, icon?: ?string}> */
    public static function fromSettings(array $settings, string $locale): array
    {
        $links = [];

        foreach (self::PLATFORMS as $platform => [$prefix]) {
            $identifier = $settings['social_profiles'][$platform] ?? null;

            if (filled($identifier)) {
                $links[] = [
                    'label' => __("studio.social_platforms.$platform", locale: $locale),
                    'url' => $prefix.rawurlencode(ltrim($identifier, '@+')),
                    'platform' => $platform,
                ];
            }
        }

        foreach ($settings['social_links'] ?? [] as $link) {
            $label = $link["label_$locale"] ?? null;
            $links[] = [
                'label' => filled($label) ? $label : $link['label'],
                'url' => $link['url'],
                'icon' => $link['icon'] ?? null,
            ];
        }

        return $links;
    }

    /** @return list<string> */
    public static function iconPaths(array $settings): array
    {
        return array_values(array_filter(array_column($settings['social_links'] ?? [], 'icon')));
    }
}
