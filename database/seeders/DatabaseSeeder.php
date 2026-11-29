<?php

namespace Database\Seeders;

use App\Models\Collection;
use Illuminate\Database\Seeder;
use Illuminate\Http\File;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        Collection::firstOrCreate(['slug_en' => 'rose-and-thorn'], [
            'slug_fa' => 'رز-و-خار',
            'name_fa' => 'رز و خار',
            'name_en' => 'Rose & Thorn',
            'description_fa' => 'رزهای سرخ، خارهای سیاه و نقش‌های گوتیک برای لباس‌های روزمره.',
            'description_en' => 'Crimson roses, black thorns, and gothic motifs for everyday clothes.',
            'published_at' => now(),
        ]);

        Collection::firstOrCreate(['slug_en' => 'sound-wave'], [
            'slug_fa' => 'موج-صدا',
            'name_fa' => 'موج صدا',
            'name_en' => 'Sound Wave',
            'description_fa' => 'از صفحهٔ وینیل تا هدفون، گیتار و ضربان موسیقی.',
            'description_en' => 'Vinyl, headphones, guitars, and the pulse of music.',
            'published_at' => now(),
        ]);

        foreach ($this->packs() as $slug => [$slugFa, $nameFa, $nameEn, $descriptionFa, $descriptionEn]) {
            $this->collection($slug, "zagh-$slug-heat-transfer-pack.webp", [
                'slug_fa' => $slugFa,
                'name_fa' => $nameFa,
                'name_en' => $nameEn,
                'description_fa' => $descriptionFa,
                'description_en' => $descriptionEn,
            ]);
        }

        $this->collection('zagh-studio', 'zagh-raven-logo-icon.webp', [
            'slug_fa' => 'استودیو-زاغ',
            'name_fa' => 'استودیو زاغ',
            'name_en' => 'Zagh Studio',
            'description_fa' => 'نشان زاغ را در اندازهٔ نمونه روی لباس‌های مختلف ببینید.',
            'description_en' => 'See how the Zagh raven looks at an illustrative print size on different garments.',
        ]);

        $this->call([CatalogDesignSeeder::class, GarmentTemplateSeeder::class]);
    }

    private function collection(string $slug, string $filename, array $copy): void
    {
        $collection = Collection::firstOrNew(['slug_en' => $slug], $copy);
        if ($collection->exists) {
            return;
        }

        $cover = Storage::disk('local')->putFileAs(
            Collection::COVER_DIRECTORY,
            new File(database_path("seeders/artwork/$filename")),
            $filename,
        );
        if ($cover === false) {
            throw new RuntimeException("Unable to copy seed image: $filename");
        }

        $collection->fill(['cover' => $cover, 'published_at' => now()])->save();
    }

    /** @return array<string, array{string, string, string, string, string}> */
    private function packs(): array
    {
        return [
            'gothic-skulls-and-bats' => [
                'جمجمه-و-خفاش', 'جمجمه و خفاش', 'Gothic Skulls & Bats',
                'جمجمه، خفاش و نقش‌های سیاه‌وسفید با حال‌وهوای گوتیک.',
                'Skulls, bats, and black-and-white gothic motifs.',
            ],
            'iranian-heritage' => [
                'میراث-ایران', 'میراث ایران', 'Iranian Heritage',
                'نقش‌ها و نمادهایی با الهام از تاریخ و هنر ایران.',
                'Motifs and symbols inspired by Iranian history and art.',
            ],
            'nirvana-seattle-grunge' => [
                'نیروانا-و-گرانج-سیاتل', 'نیروانا و گرانج سیاتل', 'Nirvana & Seattle Grunge',
                'طرح‌هایی با الهام از نیروانا و موسیقی گرانج سیاتل.',
                'Prints inspired by Nirvana and the Seattle grunge scene.',
            ],
            'van-gogh-starry-night-and-sunflowers' => [
                'ونگوگ-شب-پرستاره-و-آفتابگردان', 'ون‌گوگ، شب پرستاره و آفتابگردان', 'Van Gogh, Starry Night & Sunflowers',
                'آسمان پرستاره و آفتابگردان‌هایی با الهام از نقاشی‌های ون‌گوگ.',
                'Swirling night skies and sunflowers inspired by Van Gogh’s paintings.',
            ],
            'attack-on-titan' => [
                'حمله-به-تایتان', 'حمله به تایتان', 'Attack on Titan',
                'نشان‌ها و تصویرهای پرکنتراست با الهام از دنیای حمله به تایتان.',
                'Emblems and high-contrast illustrations inspired by Attack on Titan.',
            ],
            'internet-memes' => [
                'میم-های-اینترنتی', 'میم‌های اینترنتی', 'Internet Memes',
                'چهره‌ها و شوخی‌های تصویری آشنا از فرهنگ اینترنت.',
                'Familiar faces and visual jokes from internet culture.',
            ],
            'league-of-legends-chibi' => [
                'لیگ-افسانه-ها-چیبی', 'لیگ افسانه‌ها، چیبی', 'League of Legends Chibi',
                'شخصیت‌های لیگ افسانه‌ها در اندازه و سبک چیبی.',
                'League of Legends characters illustrated in chibi style.',
            ],
            'minecraft-comic-panels' => [
                'ماینکرفت-کمیک', 'ماینکرفت، قاب‌های کمیک', 'Minecraft Comic Panels',
                'صحنه‌های ماینکرفت در قاب‌های کمیک رنگی.',
                'Minecraft scenes framed as colorful comic panels.',
            ],
            'minecraft-pixel-faces-and-blocks' => [
                'ماینکرفت-چهره-ها-و-بلوک-ها', 'ماینکرفت، چهره‌ها و بلوک‌ها', 'Minecraft Pixel Faces & Blocks',
                'چهره‌های پیکسلی و بلوک‌های آشنا از ماینکرفت.',
                'Pixel faces and familiar blocks from Minecraft.',
            ],
            'resident-evil' => [
                'رزیدنت-اویل', 'رزیدنت اویل', 'Resident Evil',
                'نشان‌ها و طرح‌های ترسناک با الهام از رزیدنت اویل.',
                'Survival-horror motifs and emblems inspired by Resident Evil.',
            ],
            'spider-verse-chibi' => [
                'دنیای-عنکبوتی-چیبی', 'دنیای عنکبوتی، چیبی', 'Spider-Verse Chibi',
                'قهرمان‌های دنیای عنکبوتی در سبک چیبی و رنگ‌های درخشان.',
                'Spider-Verse heroes in bright colors and chibi proportions.',
            ],
            'stranger-things' => [
                'چیزهای-عجیب', 'چیزهای عجیب', 'Stranger Things',
                'نوشته‌ها و نقش‌هایی با حال‌وهوای هاوکینز و دههٔ هشتاد میلادی.',
                'Lettering and motifs inspired by Hawkins and the 1980s.',
            ],
        ];
    }
}
