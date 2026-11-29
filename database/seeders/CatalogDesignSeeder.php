<?php

namespace Database\Seeders;

use App\Models\Collection;
use App\Models\Design;
use App\Support\Artwork;
use Illuminate\Database\Seeder;
use Illuminate\Http\File;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class CatalogDesignSeeder extends Seeder
{
    public function run(): void
    {
        $motifs = $this->motifs();
        $collections = Collection::whereIn('slug_en', ['zagh-studio', ...array_keys($motifs)])
            ->get()->keyBy('slug_en');

        $this->seedDesign($collections['zagh-studio'], 'zagh-raven', 'zagh-raven-logo-persian-slogan.png', [
            'slug_fa' => 'نشان-زاغ',
            'name_fa' => 'نشان زاغ',
            'name_en' => 'Zagh Raven',
            'description_fa' => 'نشان زاغ با شعار «متفاوت باش، مثل زاغ!» برای امتحان کردن پیش‌نمایش روی لباس.',
            'description_en' => 'The Zagh raven and its Persian slogan in an illustrative garment preview.',
            'width_cm' => 18,
            'height_cm' => 18,
        ]);

        $this->seedDesign($collections['rose-and-thorn'], 'skull-and-roses', 'skull-roses.png', [
            'slug_fa' => 'جمجمه-و-رز',
            'name_fa' => 'جمجمه و رز',
            'name_en' => 'Skull & Roses',
            'description_fa' => 'جمجمهٔ نقره‌ای، رزهای سرخ و شاخه‌های خاردار. طرح را روی تی‌شرت یا هودی در رنگ‌های مختلف ببینید.',
            'description_en' => 'An engraved silver skull among crimson roses and thorns. See the motif on a tee, hoodie, or crewneck.',
            'width_cm' => 18,
            'height_cm' => 24,
        ], 'demo-skull-roses.png');

        foreach ($motifs as $collectionSlug => $designs) {
            $collection = $collections[$collectionSlug];
            foreach ($designs as $slug => [$nameEn, $nameFa]) {
                $this->seedDesign($collection, $slug, "motifs/$slug.png", [
                    'slug_fa' => trim(preg_replace('/[^\p{L}\p{N}]+/u', '-', $nameFa), '-'),
                    'name_fa' => $nameFa,
                    'name_en' => $nameEn,
                    'description_fa' => "طرح «{$nameFa}» از مجموعهٔ «{$collection->name_fa}» برای چاپ روی لباس.",
                    'description_en' => "$nameEn from the {$collection->name_en} heat-transfer collection.",
                ]);
            }
        }
    }

    private function seedDesign(Collection $collection, string $slug, string $filename, array $attributes, ?string $originalName = null): void
    {
        $design = Design::firstOrNew(['slug_en' => $slug]);
        if ($design->exists) {
            return;
        }

        $file = new File(database_path("seeders/artwork/$filename"));
        $source = Storage::disk('local')->putFileAs('originals', $file, $originalName ?? $file->getFilename());
        if ($source === false) {
            throw new RuntimeException("Unable to copy seed image: $filename");
        }

        [$pixelWidth, $pixelHeight] = getimagesize($file->getPathname());
        $centimetersPerPixel = 18 / max($pixelWidth, $pixelHeight);

        $design->fill([
            'width_cm' => round($pixelWidth * $centimetersPerPixel, 2),
            'height_cm' => round($pixelHeight * $centimetersPerPixel, 2),
            ...$attributes,
            'collection_id' => $collection->id,
            'original_path' => $source,
            'artwork_path' => app(Artwork::class)->prepare($source),
            'illustrative' => true,
            'published_at' => now(),
        ])->save();
    }

    /** @return array<string, array<string, array{string, string}>> */
    private function motifs(): array
    {
        return [
            'attack-on-titan' => [
                'scarlet-rose-insignia' => ['Scarlet Rose Insignia', 'نشان رز سرخ'],
                'scout-wings' => ['Scout Wings', 'بال‌های دیده‌بان'],
                'scout-in-crimson' => ['Scout In Crimson', 'دیده‌بان سرخ‌پوش'],
            ],
            'gothic-skulls-and-bats' => [
                'gothic-star' => ['Gothic Star', 'ستارهٔ گوتیک'],
                'skeleton-lovers' => ['Skeleton Lovers', 'عاشقان اسکلتی'],
                'skeletal-cat' => ['Skeletal Cat', 'گربهٔ اسکلتی'],
            ],
            'internet-memes' => [
                'cat-and-explosion' => ['Cat And Explosion', 'گربه و انفجار'],
                'city-stare' => ['City Stare', 'خیره به شهر'],
                'underwater-reaction' => ['Underwater Reaction', 'واکنش زیر آب'],
            ],
            'iranian-heritage' => [
                'iran-winged-emblem' => ['Iran Winged Emblem', 'نشان بال‌دار ایران'],
                'ancient-persian-profile' => ['Ancient Persian Profile', 'نیم‌رخ پارسی باستان'],
                'iran-mosaic-map' => ['Iran Mosaic Map', 'نقشهٔ کاشی‌کاری ایران'],
            ],
            'league-of-legends-chibi' => [
                'blue-braids-chibi' => ['Blue Braids Chibi', 'چیبی با گیس‌های آبی'],
                'golden-gauntlet-chibi' => ['Golden Gauntlet Chibi', 'چیبی دستکش طلایی'],
                'blue-uniform-chibi' => ['Blue Uniform Chibi', 'چیبی با لباس آبی'],
            ],
            'minecraft-comic-panels' => [
                'pixel-night-visitor' => ['Pixel Night Visitor', 'مهمان پیکسلی شب'],
                'pixel-sky-jump' => ['Pixel Sky Jump', 'پرش در آسمان پیکسلی'],
                'pixel-creeper-chase' => ['Pixel Creeper Chase', 'تعقیب کریپر پیکسلی'],
            ],
            'minecraft-pixel-faces-and-blocks' => [
                'pixel-tnt-block' => ['Pixel TNT Block', 'بلوک تی‌ان‌تی پیکسلی'],
                'pixel-diamond-ore' => ['Pixel Diamond Ore', 'سنگ الماس پیکسلی'],
                'pixel-creeper-face' => ['Pixel Creeper Face', 'چهرهٔ کریپر پیکسلی'],
            ],
            'nirvana-seattle-grunge' => [
                'nirvana-guitar-badge' => ['Nirvana Guitar Badge', 'نشان گیتار نیروانا'],
                'seattle-grunge-badge' => ['Seattle Grunge Badge', 'نشان گرانج سیاتل'],
                'grunge-smiley' => ['Grunge Smiley', 'لبخند گرانج'],
            ],
            'resident-evil' => [
                'umbrella-emblem' => ['Umbrella Emblem', 'نشان آمبرلا'],
                'nemesis-panel' => ['Nemesis Panel', 'قاب نمسیس'],
                'survivors-panel' => ['Survivors Panel', 'قاب بازماندگان'],
            ],
            'spider-verse-chibi' => [
                'scarlet-spider-mask' => ['Scarlet Spider Mask', 'نقاب عنکبوتی سرخ'],
                'spider-cat' => ['Spider Cat', 'گربهٔ عنکبوتی'],
                'pastel-spider-hood' => ['Pastel Spider Hood', 'هود عنکبوتی پاستلی'],
            ],
            'stranger-things' => [
                'stranger-lights' => ['Stranger Lights', 'چراغ‌های چیزهای عجیب'],
                'demogorgon-bloom' => ['Demogorgon Bloom', 'شکوفهٔ دموگورگن'],
                'hellfire-club' => ['Hellfire Club', 'باشگاه هل‌فایر'],
            ],
            'van-gogh-starry-night-and-sunflowers' => [
                'sunflower-portrait' => ['Sunflower Portrait', 'پرترهٔ آفتابگردان'],
                'starry-crescent' => ['Starry Crescent', 'هلال پرستاره'],
                'starry-village' => ['Starry Village', 'روستای پرستاره'],
            ],
            'rose-and-thorn' => [
                'scarlet-butterfly' => ['Scarlet Butterfly', 'پروانهٔ سرخ'],
                'rose-thorn-heart' => ['Rose & Thorn Heart', 'قلب رز و خار'],
            ],
            'sound-wave' => [
                'crimson-headphones' => ['Crimson Headphones', 'هدفون سرخ'],
                'crimson-vinyl' => ['Crimson Vinyl', 'صفحهٔ وینیل سرخ'],
                'red-cassette' => ['Red Cassette', 'نوار کاست قرمز'],
            ],
        ];
    }
}
