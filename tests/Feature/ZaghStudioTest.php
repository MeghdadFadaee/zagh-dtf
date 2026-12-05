<?php

namespace Tests\Feature;

use App\Filament\Resources\Collections\CollectionResource;
use App\Filament\Resources\Collections\Pages\CreateCollection;
use App\Filament\Resources\Collections\Pages\EditCollection;
use App\Filament\Resources\Collections\Pages\ListCollections;
use App\Filament\Resources\Designs\DesignResource;
use App\Filament\Resources\Designs\Pages\CreateDesign;
use App\Filament\Resources\Designs\Pages\EditDesign;
use App\Filament\Resources\Designs\Pages\ListDesigns;
use App\Filament\Resources\Designs\Pages\ViewDesign;
use App\Filament\Resources\GarmentTemplates\GarmentTemplateResource;
use App\Filament\Resources\GarmentTemplates\Pages\CreateGarmentTemplate;
use App\Filament\Resources\GarmentTemplates\Pages\EditGarmentTemplate;
use App\Models\Collection;
use App\Models\Design;
use App\Models\DesignDailyView;
use App\Models\GarmentTemplate;
use App\Models\User;
use App\Support\Artwork;
use App\Support\GarmentPreview;
use Dom\HTMLDocument;
use Filament\Actions\Testing\TestAction;
use Filament\Auth\Pages\EditProfile;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class ZaghStudioTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->withoutVite();
        $this->seed();
    }

    public function test_seed_imports_all_packs_with_individual_designs(): void
    {
        $packs = collect(glob(database_path('seeders/artwork/zagh-*-heat-transfer-pack.webp')))
            ->map(fn (string $path) => str(basename($path))->after('zagh-')->before('-heat-transfer-pack.webp')->toString());
        $this->assertCount(12, $packs);

        $collections = Collection::published()->get()->keyBy('slug_en');
        $this->assertCount(15, $collections);
        foreach ($packs->push('zagh-studio') as $slug) {
            $collection = $collections->get($slug);
            $this->assertNotNull($collection, $slug);
            $this->get($collection->coverUrl())
                ->assertOk()->assertHeader('Content-Type', 'image/webp');
        }

        foreach ($collections as $collection) {
            $this->assertSame($collection->slug_en === 'zagh-studio' ? 1 : 3, $collection->designs()->visible()->count());
        }
        $this->assertDatabaseCount('designs', 43);

        $design = Design::visible()->where('slug_en', 'gothic-star')->firstOrFail();
        Storage::disk('local')->assertExists([$design->original_path, $design->artwork_path]);
        $this->assertTrue($design->illustrative);
        $this->get(route('en.catalog'))->assertOk()->assertSee('Internet Memes')->assertSee('Stranger Things');
        $this->get(route('en.collection', 'gothic-skulls-and-bats'))->assertOk()->assertSee('Gothic Star');
        $this->get(route('fa.design', $design->slug_fa))->assertOk()->assertSee('ستارهٔ گوتیک');
        $this->get(route('artwork', ['id' => $design->id, 'file' => basename($design->artwork_path)]))
            ->assertOk()->assertHeader('Content-Type', 'image/webp');
    }

    public function test_upgrade_restores_the_old_catalog_and_reseeding_preserves_staff_changes(): void
    {
        $studio = Collection::where('slug_en', 'zagh-studio')->firstOrFail();
        $studio->update(['name_en' => 'Studio staff edit']);
        $raven = Design::where('slug_en', 'zagh-raven')->firstOrFail();
        $raven->update(['published_at' => null]);

        $rose = Collection::where('slug_en', 'rose-and-thorn')->firstOrFail();
        $rose->update(['published_at' => null]);
        $sound = Collection::where('slug_en', 'sound-wave')->firstOrFail();
        $sound->update(['published_at' => null]);
        $oldDesign = Design::where('slug_en', 'skull-and-roses')->firstOrFail();
        $oldDesign->update(['published_at' => null]);

        $customCollection = Collection::where('slug_en', 'internet-memes')->firstOrFail();
        $customCover = $customCollection->cover;
        $customCollection->update(['published_at' => null]);
        $template = GarmentTemplate::where('photo', 'garments/tee-ink.webp')->firstOrFail();
        $template->update(['photo' => 'previous-brand/'.$template->photo, 'pixels_per_cm' => 6.5]);

        $migration = require database_path('migrations/2026_11_29_065852_restore_original_catalog_entries.php');
        $migration->up();
        $this->seed();

        $this->assertDatabaseCount('collections', 15);
        $this->assertDatabaseCount('designs', 43);
        $this->assertNotNull($oldDesign->fresh()->published_at);
        $this->assertSame($oldDesign->artwork_path, $oldDesign->fresh()->artwork_path);
        $this->assertNotNull($rose->fresh()->published_at);
        $this->assertNull($rose->fresh()->cover);
        $this->assertNotNull($sound->fresh()->published_at);
        $this->assertNull($raven->fresh()->published_at);
        $this->assertNull($customCollection->fresh()->published_at);
        $this->assertSame($customCover, $customCollection->fresh()->cover);
        $this->assertSame('Studio staff edit', $studio->fresh()->name_en);
        $this->assertSame($studio->cover, $studio->fresh()->cover);
        $this->assertSame('garments/tee-ink.webp', $template->fresh()->photo);
        $this->assertSame(6.5, (float) $template->fresh()->pixels_per_cm);
    }

    public function test_dashboard_counts_catalog_items_and_publication_states(): void
    {
        $dashboard = route('filament.studio.pages.dashboard');
        $this->get($dashboard)->assertRedirect(route('filament.studio.auth.login'));
        $this->actingAs(User::factory()->create())->get($dashboard)->assertForbidden();

        $design = Design::where('slug_en', 'skull-and-roses')->firstOrFail();
        $hiddenCollection = Collection::where('slug_en', 'iranian-heritage')->firstOrFail();
        $hiddenCollection->update(['published_at' => null]);
        $draft = $design->replicate()->fill([
            'name_fa' => 'طرح تازه', 'slug_fa' => 'طرح-تازه', 'slug_en' => 'test-draft', 'published_at' => null,
        ]);
        $draft->save();
        $design->replicate()->fill([
            'slug_fa' => 'طرح-پنهان', 'slug_en' => 'test-hidden', 'collection_id' => $hiddenCollection->id,
        ])->save();

        $response = $this->actingAs(User::factory()->create(['is_staff' => true]))->get($dashboard)
            ->assertOk()
            ->assertSee('آخرین تغییرات طرح‌ها')
            ->assertSee(DesignResource::getUrl('view', ['record' => $draft], panel: 'studio'))
            ->assertSee('در مجموعهٔ «رز و خار»، ۳ طرح روی سایت و ۱ طرح خارج از سایت است.')
            ->assertSee('در مجموعهٔ «میراث ایران»، ۰ طرح روی سایت و ۴ طرح خارج از سایت است.');

        $document = HTMLDocument::createFromString($response->getContent(), LIBXML_NOERROR);
        $stats = [];
        foreach ($document->querySelectorAll('.fi-wi-stats-overview-stat') as $card) {
            $label = trim($card->querySelector('.fi-wi-stats-overview-stat-label')->textContent);
            $stats[$label] = trim($card->querySelector('.fi-wi-stats-overview-stat-value')->textContent);
        }

        $this->assertSame([
            'کل طرح‌ها' => '۴۵',
            'طرح‌های روی سایت' => '۴۰',
            'پیش‌نویس‌ها' => '۱',
            'طرح‌های پنهان' => '۴',
            'مجموعه‌ها' => '۱۵',
            'قالب‌های لباس' => '۲۹',
        ], $stats);
    }

    public function test_public_pages_are_localized_and_stateless(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('lang="fa" dir="rtl"', escape: false)
            ->assertSee('یه طرح تازه')
            ->assertSee('property="og:site_name" content="زاغ"', escape: false)
            ->assertSee('<link rel="icon" href="'.asset('zagh/raven-favicon.png').'"', escape: false)
            ->assertSee('/zagh/favicon.png')
            ->assertSee('/zagh/hero.webp')
            ->assertSee('class="hero-caption" dir="rtl">تصویرسازی «رز و خار»', escape: false)
            ->assertHeaderMissing('Set-Cookie');

        $this->get('/en')
            ->assertOk()
            ->assertSee('property="og:site_name" content="Zagh"', escape: false)
            ->assertSee('<link rel="icon" href="'.asset('zagh/raven-favicon.png').'"', escape: false)
            ->assertSee('class="hero-caption" dir="ltr">Rose &amp; Thorn styling mockup', escape: false);

        $design = Design::firstOrFail();
        $persian = route('fa.design', $design->slug_fa);
        $english = route('en.design', $design->slug_en);

        $this->get($english)
            ->assertOk()
            ->assertSee('lang="en" dir="ltr"', escape: false)
            ->assertSee('Zagh Raven')
            ->assertSee('hreflang="fa" href="'.$persian.'"', escape: false)
            ->assertSee('rel="canonical" href="'.$english.'"', escape: false)
            ->assertHeaderMissing('Set-Cookie');
    }

    public function test_navigation_links_to_the_current_language_and_shows_the_design_path(): void
    {
        $raven = Design::where('slug_en', 'zagh-raven')->with('collection')->firstOrFail();
        $designUrl = route('fa.design', $raven->slug_fa);
        $response = $this->get($designUrl)->assertOk();
        $document = HTMLDocument::createFromString($response->getContent(), LIBXML_NOERROR);

        $this->assertSame($designUrl, $document->querySelector('#studio-navigation a[aria-current="page"]')?->getAttribute('href'));
        $this->assertSame(route('fa.guides').'#care', $document->querySelector('#studio-navigation a[href$="#care"]')?->getAttribute('href'));
        $this->assertSame(route('en.design', $raven->slug_en), $document->querySelector('header a[hreflang="en"]')?->getAttribute('href'));

        $breadcrumbLinks = [];
        foreach ($document->querySelectorAll('main nav a') as $link) {
            $breadcrumbLinks[] = $link->getAttribute('href');
        }

        $this->assertSame([
            route('fa.home'),
            route('fa.catalog'),
            route('fa.collection', $raven->collection->slug_fa),
        ], $breadcrumbLinks);
        $this->assertSame($raven->name_fa, trim($document->querySelector('main nav [aria-current="page"]')->textContent));
    }

    public function test_navigation_excludes_unpublished_collections_and_previews(): void
    {
        $collection = Collection::where('slug_en', 'rose-and-thorn')->firstOrFail();
        $collection->update(['published_at' => null]);
        $raven = Design::where('slug_en', 'zagh-raven')->firstOrFail();
        $raven->collection->update(['published_at' => null]);

        $this->get(route('en.guides'))
            ->assertOk()
            ->assertSee(route('en.collection', 'sound-wave'))
            ->assertDontSee(route('en.collection', $collection->slug_en))
            ->assertDontSee(route('en.design', $raven->slug_en));
    }

    public function test_design_page_views_are_aggregated_by_design_and_tehran_day(): void
    {
        $design = Design::firstOrFail();
        $beforeMidnight = DesignDailyView::today()->addDay()->subMinute();
        $this->travelTo($beforeMidnight);

        $persian = route('fa.design', $design->slug_fa);
        $english = route('en.design', $design->slug_en);
        $this->get($persian)->assertOk()->assertHeaderMissing('Set-Cookie');
        $this->get($english)->assertOk()->assertHeaderMissing('Set-Cookie');
        $this->head($persian)->assertOk();
        $this->get(route('en.design', 'unavailable'))->assertNotFound();
        $this->get(route('artwork', ['id' => $design->id, 'file' => basename($design->artwork_path)]))->assertOk();

        $this->actingAs(User::factory()->create(['is_staff' => true]))
            ->get(route('studio.preview', ['id' => $design->id, 'locale' => 'fa']))->assertOk();

        $this->assertDatabaseCount('design_daily_views', 1);
        $this->assertDatabaseHas('design_daily_views', [
            'design_id' => $design->id, 'viewed_on' => $beforeMidnight->toDateString(), 'views' => 2,
        ]);

        $this->travelTo($beforeMidnight->addMinutes(2));
        $this->get($english)->assertOk()->assertHeaderMissing('Set-Cookie');
        $this->assertDatabaseCount('design_daily_views', 2);
        $this->assertDatabaseHas('design_daily_views', [
            'design_id' => $design->id, 'viewed_on' => $beforeMidnight->addDay()->toDateString(), 'views' => 1,
        ]);
        $this->assertEquals($design->updated_at, $design->fresh()->updated_at);

        $this->get(route('filament.studio.pages.dashboard'))->assertOk()->assertSee('۳ بازدید در ۱۴ روز اخیر');
        $this->get(DesignResource::getUrl('view', ['record' => $design], panel: 'studio'))
            ->assertOk()->assertSee('کل بازدیدها');
    }

    public function test_drafts_and_their_media_are_private(): void
    {
        $design = Design::firstOrFail();
        $design->update(['published_at' => null]);
        $parameters = ['id' => $design->id, 'file' => basename($design->artwork_path)];
        $public = route('en.design', $design->slug_en);
        $preview = route('studio.preview', ['id' => $design->id, 'locale' => 'en']);
        $previewArt = route('studio.preview-art', $parameters);

        $this->get($public)->assertNotFound();
        $this->get(route('artwork', $parameters))->assertNotFound();
        $this->get($preview)->assertRedirect(route('filament.studio.auth.login'));
        $this->get('/sitemap.xml')->assertOk()
            ->assertDontSee($public)
            ->assertDontSee(route('artwork', $parameters, absolute: false));

        $this->actingAs(User::factory()->create())->get($preview)->assertForbidden();
        $this->get($previewArt)->assertForbidden();

        $staff = User::factory()->create(['is_staff' => true]);
        $this->actingAs($staff)->get($preview)->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('name="robots" content="noindex, nofollow"', escape: false)
            ->assertDontSee('property="og:image"', escape: false)
            ->assertDontSee('rel="canonical"', escape: false);
        $this->get($previewArt)->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertHeader('Content-Type', 'image/webp')
            ->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_robots_advertises_the_canonical_sitemap_without_starting_a_session(): void
    {
        config(['app.url' => 'https://zagh.example/', 'app.indexable' => true]);

        $this->get('http://preview.example/robots.txt')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertHeaderMissing('Set-Cookie')
            ->assertContent("User-agent: *\nDisallow:\n\nSitemap: https://zagh.example/sitemap.xml\n");
    }

    public function test_login_and_health_check_tell_crawlers_to_exclude_them(): void
    {
        config(['app.indexable' => true]);

        $this->get(route('filament.studio.auth.login'))->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->get('/up')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->get('/')->assertOk()->assertHeaderMissing('X-Robots-Tag');
    }

    public function test_staging_excludes_both_locales_from_indexing(): void
    {
        config(['app.indexable' => false]);

        foreach (['/', '/en'] as $path) {
            $this->get($path)->assertOk()
                ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
                ->assertHeaderMissing('Set-Cookie');
        }

        $this->get('/robots.txt')->assertOk()->assertContent("User-agent: *\nDisallow:\n");
    }

    public function test_homepage_heading_words_are_separated_in_both_languages(): void
    {
        foreach (['/' => 'یه طرح تازه برای لباست.', '/en' => 'A fresh print for your clothes.'] as $path => $heading) {
            $response = $this->get($path)->assertOk();
            $document = HTMLDocument::createFromString($response->getContent(), LIBXML_NOERROR);

            $this->assertSame($heading, str($document->querySelector('h1')->textContent)->squish()->toString());
        }
    }

    public function test_sitemap_lists_both_published_locales_and_their_public_images(): void
    {
        config(['app.url' => 'https://zagh.example']);
        $design = Design::firstOrFail();
        $collection = Collection::where('slug_en', 'gothic-skulls-and-bats')->firstOrFail();

        $response = $this->get('http://preview.example/sitemap.xml')->assertOk()->assertHeaderMissing('Set-Cookie');

        $xml = simplexml_load_string($response->getContent());
        $this->assertNotFalse($xml);
        $imagesByPage = [];
        foreach ($xml->url as $entry) {
            $image = $entry->children('http://www.google.com/schemas/sitemap-image/1.1')->image;
            $imagesByPage[(string) $entry->loc] = (string) $image?->loc;
        }

        $artwork = 'https://zagh.example/artwork/'.$design->id.'/'.basename($design->artwork_path);
        $cover = 'https://zagh.example/collection-covers/'.$collection->id.'/'.basename($collection->cover);
        $this->assertCount(124, $xml->url);
        $this->assertCount(124, $imagesByPage);
        $this->assertCount(58, array_unique(array_filter($imagesByPage)));
        $this->assertSame($artwork, $imagesByPage['https://zagh.example/designs/'.rawurlencode($design->slug_fa)]);
        $this->assertSame($artwork, $imagesByPage['https://zagh.example/en/designs/'.$design->slug_en]);
        $this->assertSame($cover, $imagesByPage['https://zagh.example/en/collections/'.$collection->slug_en]);
        $this->assertSame('', $imagesByPage['https://zagh.example/en/collections/sound-wave']);
        $this->assertSame('https://zagh.example/zagh/hero.webp', $imagesByPage['https://zagh.example/']);
        $this->assertSame('https://zagh.example/zagh/guide-workbench.webp', $imagesByPage['https://zagh.example/en/guides']);
        $this->assertSame('', $imagesByPage['https://zagh.example/shopping-help']);
        $this->assertSame('', $imagesByPage['https://zagh.example/en/shopping-help']);
        $response->assertDontSee('preview.example');
    }

    public function test_homepage_site_name_matches_the_persian_brand(): void
    {
        config(['app.url' => 'https://zagh.example']);

        $response = $this->get('http://preview.example/')->assertOk();
        $document = HTMLDocument::createFromString($response->getContent(), LIBXML_NOERROR);
        $schema = json_decode($document->querySelector('script[type="application/ld+json"]')->textContent, true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame('WebSite', $schema['@type']);
        $this->assertSame('زاغ', $schema['name']);
        $this->assertSame('Zagh', $schema['alternateName']);
        $this->assertSame('https://zagh.example/', $schema['url']);
        $this->assertSame('https://zagh.example/zagh/hero.webp', $document->querySelector('meta[property="og:image"]')->getAttribute('content'));
    }

    public function test_collection_and_guide_share_images_use_the_canonical_host(): void
    {
        config(['app.url' => 'https://zagh.example']);
        $collection = Collection::where('slug_en', 'gothic-skulls-and-bats')->firstOrFail();
        $cover = 'https://zagh.example/collection-covers/'.$collection->id.'/'.basename($collection->cover);

        $this->get('http://preview.example/en/collections/gothic-skulls-and-bats')->assertOk()
            ->assertSee('property="og:image" content="'.$cover.'"', escape: false);
        $this->get('http://preview.example/en/collections/sound-wave')->assertOk()
            ->assertSee('property="og:image" content="https://zagh.example/zagh/raven-logo.webp"', escape: false);
        $this->get('http://preview.example/en/guides')->assertOk()
            ->assertSee('property="og:image" content="https://zagh.example/zagh/guide-workbench.webp"', escape: false);
    }

    public function test_design_metadata_uses_localized_canonical_urls_and_the_public_artwork(): void
    {
        config(['app.url' => 'https://zagh.example']);
        $design = Design::firstOrFail();
        $english = 'https://zagh.example/en/designs/'.$design->slug_en;
        $persian = 'https://zagh.example/designs/'.rawurlencode($design->slug_fa);
        $artwork = 'https://zagh.example/artwork/'.$design->id.'/'.basename($design->artwork_path);

        $response = $this->get('http://preview.example/en/designs/'.$design->slug_en.'?ref=share')->assertOk();
        $document = HTMLDocument::createFromString($response->getContent(), LIBXML_NOERROR);

        $this->assertSame($english, $document->querySelector('link[rel="canonical"]')->getAttribute('href'));
        $this->assertSame($english, $document->querySelector('link[hreflang="en"]')->getAttribute('href'));
        $this->assertSame($persian, $document->querySelector('link[hreflang="fa"]')->getAttribute('href'));
        $this->assertSame($persian, $document->querySelector('link[hreflang="x-default"]')->getAttribute('href'));
        $this->assertSame('http://preview.example/designs/'.rawurlencode($design->slug_fa), $document->querySelector('a.language')->getAttribute('href'));
        $this->assertSame($english, $document->querySelector('meta[property="og:url"]')->getAttribute('content'));
        $this->assertSame($artwork, $document->querySelector('meta[property="og:image"]')->getAttribute('content'));
        $this->assertSame($design->name_en, $document->querySelector('meta[property="og:image:alt"]')->getAttribute('content'));

        $schema = json_decode($document->querySelector('script[type="application/ld+json"]')->textContent, true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('BreadcrumbList', $schema['@type']);
        $this->assertSame([
            'https://zagh.example/en',
            'https://zagh.example/en/collections',
            'https://zagh.example/en/collections/'.$design->collection->slug_en,
            $english,
        ], array_column($schema['itemListElement'], 'item'));
    }

    public function test_the_static_guide_has_localized_metadata_and_redirects_legacy_links(): void
    {
        $persian = route('fa.guides');
        $english = route('en.guides');

        $this->get($persian)
            ->assertOk()
            ->assertSee('آموزش نصب استیکر حرارتی DTF و مراقبت از چاپ')
            ->assertSee('rel="canonical" href="'.$persian.'"', escape: false)
            ->assertSee('hreflang="en" href="'.$english.'"', escape: false)
            ->assertSee('id="care"', escape: false)
            ->assertHeaderMissing('Set-Cookie');

        $this->get($english)
            ->assertOk()
            ->assertSee('How to apply and care for a DTF heat transfer')
            ->assertSee('hreflang="fa" href="'.$persian.'"', escape: false);

        $this->get('/guides/'.rawurlencode('نصب-و-مراقبت'))->assertStatus(301)->assertRedirect($persian);
        $this->get('/en/guides/apply-and-care')->assertStatus(301)->assertRedirect($english);
        $this->get('/sitemap.xml')->assertOk()->assertSee($persian)->assertSee($english)->assertDontSee('/guides/apply-and-care');
    }

    public function test_calibration_uses_actual_width_and_excludes_small_placements(): void
    {
        $design = Design::firstOrFail();
        $templates = app(GarmentPreview::class)->options($design);
        $this->assertCount(29, $templates);
        $fronts = collect($templates)->where('side', 'front')->groupBy('garment');
        $this->assertCount(6, $fronts);
        foreach ($fronts as $garment) {
            $this->assertGreaterThanOrEqual(4, $garment->pluck('color')->unique()->count());
        }

        foreach ($templates as $template) {
            $this->assertFileExists(public_path(ltrim(parse_url($template['photo'], PHP_URL_PATH), '/')));
            $this->assertGreaterThanOrEqual(3, count($template['placements']));
        }

        $backs = collect($templates)->where('garment', 'tee')->where('side', 'back');
        $this->assertCount(4, $backs);
        $this->assertSame(['back', 'upper-back', 'lower-back'], array_keys($backs->first()['placements']));
        $this->assertEqualsWithDelta(100 * 18 * 5.9 / 627, $templates[0]['width'], 0.001);
        $this->assertArrayHasKey('chest', $templates[0]['placements']);
        $this->assertArrayNotHasKey('left-chest', $templates[0]['placements']);
    }

    public function test_staff_can_upload_review_and_publish_a_design(): void
    {
        $this->actingAs(User::factory()->create(['is_staff' => true]));
        Filament::setCurrentPanel(Filament::getPanel('studio'));

        $file = UploadedFile::fake()->createWithContent('test-art.png', file_get_contents(database_path('seeders/artwork/zagh-raven-logo-persian-slogan.png')));
        Livewire::test(CreateDesign::class)
            ->fillForm([
                'name_fa' => 'نقش آزمایش',
                'slug_fa' => 'نقش-آزمایش',
                'description_fa' => 'پیش‌نمایش طرح آزمایشی',
                'name_en' => 'Upload test motif',
                'slug_en' => 'upload-test-motif',
                'description_en' => 'A temporary motif for the upload acceptance test.',
                'collection_id' => Collection::where('slug_en', 'zagh-studio')->firstOrFail()->id,
                'width_cm' => 12,
                'height_cm' => 16,
                'original_path' => [$file],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $design = Design::where('slug_en', 'upload-test-motif')->firstOrFail();
        $this->assertNull($design->published_at);
        Storage::disk('local')->assertExists([$design->original_path, $design->artwork_path]);
        $this->get(route('studio.preview', ['id' => $design->id, 'locale' => 'en']))->assertOk();
        $this->get('/en/designs/upload-test-motif')->assertNotFound();

        Livewire::test(ListDesigns::class)
            ->callAction(TestAction::make('publish')->table($design))
            ->assertHasNoActionErrors();

        $this->assertNotNull($design->fresh()->published_at);
        $this->get('/en/designs/upload-test-motif')->assertOk();
        $this->get(route('artwork', ['id' => $design->id, 'file' => basename($design->artwork_path)]))
            ->assertOk()->assertHeader('Content-Type', 'image/webp');
    }

    public function test_staff_can_view_edit_and_delete_a_published_design(): void
    {
        $design = Design::firstOrFail();
        $view = DesignResource::getUrl('view', ['record' => $design], panel: 'studio');
        $edit = DesignResource::getUrl('edit', ['record' => $design], panel: 'studio');
        $this->get($view)->assertRedirect(route('filament.studio.auth.login'));
        $this->actingAs(User::factory()->create())->get($edit)->assertForbidden();

        $this->actingAs(User::factory()->create(['is_staff' => true]));
        $this->get($view)->assertOk()
            ->assertSee($design->description_fa)->assertSee($design->description_en)
            ->assertSee('نتایج جست‌وجو در پنل')->assertDontSee('Press Down arrow');
        $this->get($edit)->assertOk()->assertSee('تغییرات این طرح');

        Livewire::test(EditDesign::class, ['record' => $design->id])
            ->fillForm(['name_en' => 'Updated published design', 'width_cm' => 90])
            ->call('save')
            ->assertHasFormErrors(['width_cm'])
            ->fillForm(['width_cm' => 19])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertEquals($design->published_at, $design->fresh()->published_at);
        $this->assertSame($design->artwork_path, $design->fresh()->artwork_path);
        $this->get(route('en.design', $design->slug_en))->assertOk()->assertSee('Updated published design');

        Livewire::test(ViewDesign::class, ['record' => $design->id])->callAction('delete')->assertHasNoActionErrors();
        $this->assertModelMissing($design);
        $this->get(route('en.design', $design->slug_en))->assertNotFound();
    }

    public function test_staff_can_manage_collections_and_their_draft_covers(): void
    {
        $this->actingAs(User::factory()->create(['is_staff' => true]));
        $this->get(CollectionResource::getUrl('index', panel: 'studio'))->assertOk()->assertSee('تعداد طرح‌ها');
        $existing = Collection::whereHas('designs')->firstOrFail();
        Livewire::test(ListCollections::class)->assertActionHidden(TestAction::make('delete')->table($existing));

        Livewire::test(CreateCollection::class)->fillForm([
            'name_fa' => 'مجموعهٔ آزمون',
            'slug_fa' => 'مجموعه-آزمون',
            'description_fa' => 'توضیحات فارسی مجموعه',
            'name_en' => 'Test collection',
            'slug_en' => 'test-collection',
            'description_en' => 'English collection description',
            'cover_upload' => [UploadedFile::fake()->image('cover.png', 130, 180)],
        ])->call('create')->assertHasNoFormErrors();

        $collection = Collection::where('slug_en', 'test-collection')->firstOrFail();
        $url = route('en.collection', $collection->slug_en);
        Storage::disk('local')->assertExists($collection->cover);
        $this->get(CollectionResource::getUrl('view', ['record' => $collection], panel: 'studio'))->assertOk()
            ->assertSee('English collection description')
            ->assertSee($collection->coverUrl(preview: true));
        $this->get($collection->coverUrl(preview: true))->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->get($collection->coverUrl())->assertNotFound();
        $this->get($url)->assertNotFound();

        Livewire::test(ListCollections::class)->callAction(TestAction::make('publish')->table($collection))->assertHasNoActionErrors();
        $this->get($url)->assertOk()->assertSee($collection->coverUrl());
        $this->get($collection->coverUrl())->assertOk()->assertHeader('Content-Type', 'image/webp')->assertHeaderMissing('Set-Cookie');

        $design = $existing->designs()->firstOrFail();
        $designUrl = route('en.design', $design->slug_en);
        Livewire::test(EditDesign::class, ['record' => $design->id])
            ->fillForm(['collection_id' => $collection->id])->call('save')->assertHasNoFormErrors();
        $this->assertTrue($design->fresh()->collection->is($collection));
        $this->get($designUrl)->assertOk();

        Livewire::test(EditCollection::class, ['record' => $collection->id])
            ->fillForm(['description_en' => 'Updated collection description'])
            ->call('save')->assertHasNoFormErrors();
        $this->get($url)->assertOk()->assertSee('Updated collection description');

        Livewire::test(ListCollections::class)->callAction(TestAction::make('unpublish')->table($collection))->assertHasNoActionErrors();
        $this->get($url)->assertNotFound();
        $this->get($designUrl)->assertNotFound();
        $this->get($collection->coverUrl())->assertNotFound();
        Livewire::test(ListCollections::class)->assertActionHidden(TestAction::make('delete')->table($collection));

        Livewire::test(EditDesign::class, ['record' => $design->id])
            ->fillForm(['collection_id' => $existing->id])->call('save')->assertHasNoFormErrors();
        $this->get($designUrl)->assertOk();
        Livewire::test(ListCollections::class)->callAction(TestAction::make('delete')->table($collection))->assertHasNoActionErrors();
        $this->assertModelMissing($collection);
    }

    public function test_staff_can_save_a_garment_photo_and_calibrated_placements(): void
    {
        $this->actingAs(User::factory()->create(['is_staff' => true]));
        $this->get(GarmentTemplateResource::getUrl('index', panel: 'studio'))->assertOk()->assertSee('قالب‌های لباس');

        Livewire::test(CreateGarmentTemplate::class)->fillForm([
            'name_fa' => 'پشت نمونه',
            'name_en' => 'Sample back',
            'garment' => 'tee',
            'color' => 'crimson',
            'side' => 'back',
            'photo_upload' => [UploadedFile::fake()->image('blank.png', 628, 628)],
            'pixels_per_cm' => 6,
            'placements' => [['placement' => 'back', 'x' => 50, 'y' => 45, 'max_width_cm' => 32, 'max_height_cm' => 30]],
        ])->call('create')->assertHasNoFormErrors();

        $template = GarmentTemplate::where('name_en', 'Sample back')->firstOrFail();
        $this->assertSame(628, $template->photo_width_px);
        $this->assertSame(45, $template->placements['back']['y']);
        $this->get($template->photoUrl())->assertOk()->assertHeader('Content-Type', 'image/webp')->assertHeaderMissing('Set-Cookie');
        $this->get(GarmentTemplateResource::getUrl('view', ['record' => $template], panel: 'studio'))->assertOk()->assertSee('مرکز افقی از چپ');

        Livewire::test(EditGarmentTemplate::class, ['record' => $template->id])
            ->fillForm(['pixels_per_cm' => 6.5])
            ->call('save')->assertHasNoFormErrors();

        $option = collect(app(GarmentPreview::class)->options(Design::firstOrFail()))->firstWhere('photo', $template->photoUrl());
        $this->assertEqualsWithDelta(100 * 18 * 6.5 / 628, $option['width'], 0.001);
    }

    public function test_staff_can_edit_their_profile_from_the_branded_panel(): void
    {
        $login = route('filament.studio.auth.login');
        $profile = route('filament.studio.auth.profile');

        $this->get('/en')->assertOk()->assertSee('lang="en" dir="ltr"', escape: false);
        $this->get($login)->assertOk()
            ->assertSeeInOrder(['<html', 'lang="fa"', 'dir="rtl"'], escape: false)
            ->assertSee('ورود به حساب کاربری')
            ->assertSee('استودیو زاغ')
            ->assertSee('<link rel="icon" href="'.asset('zagh/raven-favicon.png').'"', escape: false)
            ->assertSee('/zagh/favicon.png')
            ->assertSee('class="zagh-wordmark"', escape: false)
            ->assertSee('/zagh/wordmark.css');
        $this->get($profile)->assertRedirect($login);
        $this->actingAs(User::factory()->create())->get($profile)->assertForbidden();

        $staff = User::factory()->create(['is_staff' => true]);
        $this->actingAs($staff)->get($profile)->assertOk()
            ->assertSee('نوار بالای پنل')
            ->assertSee('رفتن به محتوای اصلی')
            ->assertSee('پروفایل')
            ->assertSee('طرح‌ها')
            ->assertSee('تنظیمات استودیو')
            ->assertSeeInOrder([
                'class="fi-topbar-start"',
                'class="zagh-wordmark"',
                'class="fi-topbar-nav-groups"',
            ], escape: false);

        $this->get(route('filament.studio.resources.designs.index'))->assertOk()
            ->assertSee('افزودن طرح')
            ->assertSee('زمان انتشار')
            ->assertSee('لغو انتشار');

        $this->get(route('filament.studio.resources.designs.create'))->assertOk()
            ->assertSee('مشخصات چاپ')
            ->assertSee('انگلیسی')
            ->assertSee('با پس‌زمینهٔ شفاف')
            ->assertDontSee('Loading...');

        Filament::setCurrentPanel(Filament::getPanel('studio'));
        $items = collect(Filament::getNavigation())->flatMap(fn ($group) => $group->getItems());
        $this->assertNotEmpty($items);
        foreach ($items as $item) {
            $this->assertNotNull($item->getIcon());
        }

        Livewire::test(EditProfile::class)
            ->fillForm([
                'name' => 'Studio Editor',
                'email' => 'editor@example.com',
                'password' => 'studio-password-new',
                'passwordConfirmation' => 'studio-password-new',
                'currentPassword' => 'incorrect',
            ])
            ->call('save')
            ->assertHasFormErrors(['currentPassword' => 'current_password'])
            ->assertSee('رمز عبور فعلی نادرست است.')
            ->fillForm(['currentPassword' => 'password'])
            ->call('save')
            ->assertHasNoFormErrors();

        $staff->refresh();
        $this->assertSame('Studio Editor', $staff->name);
        $this->assertSame('editor@example.com', $staff->email);
        $this->assertTrue(Hash::check('studio-password-new', $staff->password));
    }

    public function test_artwork_processing_rejects_invalid_uploads(): void
    {
        Storage::disk('local')->put('originals/invalid.png', 'Not an image.');
        $this->expectException(ValidationException::class);
        app(Artwork::class)->prepare('originals/invalid.png');
    }
}
