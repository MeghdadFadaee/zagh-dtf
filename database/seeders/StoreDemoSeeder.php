<?php

namespace Database\Seeders;

use App\Models\Collection;
use App\Models\Setting;
use App\Support\StoreSettings;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class StoreDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException('StoreDemoSeeder is available only in the local environment.');
        }

        $settings = Setting::read(StoreSettings::KEY);
        if ($settings !== null && ! ($settings['demo'] ?? false)) {
            throw new RuntimeException('StoreDemoSeeder cannot replace existing checkout settings.');
        }

        $prices = [
            'gothic-skulls-and-bats' => 185_000,
            'iranian-heritage' => 210_000,
            'nirvana-seattle-grunge' => 195_000,
            'van-gogh-starry-night-and-sunflowers' => 220_000,
            'internet-memes' => 175_000,
            'rose-and-thorn' => 165_000,
        ];

        if (! Collection::published()->whereIn('slug_en', array_keys($prices))->exists()) {
            throw new RuntimeException('Run the catalog seeder before loading demo prices.');
        }

        DB::transaction(function () use ($prices): void {
            foreach ($prices as $slug => $price) {
                Collection::published()->where('slug_en', $slug)->whereNull('price_toman')
                    ->update(['price_toman' => $price, 'stock' => 12]);
            }

            Setting::write(StoreSettings::KEY, [
                'demo' => true,
                'shipping_toman' => 35_000,
                'card_number' => '0000000000000000',
                'cardholder' => 'Zagh Demo',
            ]);
        });
    }
}
