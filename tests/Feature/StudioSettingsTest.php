<?php

namespace Tests\Feature;

use App\Filament\Pages\StudioSettings;
use App\Models\Setting;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class StudioSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_studio_settings_are_private_and_unset_footer_details_are_hidden(): void
    {
        $settings = route('filament.studio.pages.settings');

        $this->get($settings)->assertRedirect(route('filament.studio.auth.login'));
        $this->actingAs(User::factory()->create())->get($settings)->assertForbidden();

        $this->get('/en/guides')->assertOk()
            ->assertDontSee('Contact the studio')
            ->assertDontSee('Studio address')
            ->assertDontSee('Licensing')
            ->assertDontSee('Social links')
            ->assertHeaderMissing('Set-Cookie');
    }

    public function test_staff_can_save_and_clear_the_bilingual_public_footer(): void
    {
        Setting::write('test.other_setting', false);
        $this->actingAs(User::factory()->create(['is_staff' => true]));
        Filament::setCurrentPanel(Filament::getPanel('studio'));

        $this->get(route('filament.studio.pages.settings'))->assertOk()
            ->assertSee('تنظیمات استودیو')
            ->assertSee('ذخیرهٔ تنظیمات')
            ->assertSee('افزودن شماره تلفن')
            ->assertSee('انگلیسی');

        $this->get('/studio/site-footer')->assertNotFound();

        Livewire::test(StudioSettings::class)
            ->fillForm(['email' => 'invalid-address', 'phone_numbers' => [['number' => 'not-a-number']]])
            ->call('save')
            ->assertHasFormErrors(['email' => 'email', 'phone_numbers.0.number' => 'regex'])
            ->assertSee('برای «نشانی ایمیل» یک نشانی ایمیل معتبر وارد کنید.');

        $settings = [
            'phone_numbers' => [['number' => '۰۲۱ ۱۲۳۴-۵۶۷۸'], ['number' => '+98 (912) 345 6789']],
            'email' => 'studio@example.com',
            'postal_code' => '0012345678',
            'address_fa' => "تهران، خیابان نمونه\nطبقهٔ دوم",
            'address_en' => "Sample Street, Tehran\nSecond floor",
            'contact_note_fa' => 'پاسخ‌گویی از شنبه تا چهارشنبه',
            'contact_note_en' => 'Available Saturday to Wednesday',
            'licensing_fa' => 'متن مجوز فارسی',
            'licensing_en' => 'Test licensing text <b>with angle brackets</b>',
        ];

        Livewire::test(StudioSettings::class)
            ->fillForm($settings)
            ->call('save')
            ->assertHasNoFormErrors();

        $this->get('/')->assertOk()
            ->assertSee('href="tel:02112345678"', escape: false)
            ->assertSee('href="tel:+989123456789"', escape: false)
            ->assertSee('href="mailto:studio@example.com"', escape: false)
            ->assertSee($settings['postal_code'])
            ->assertSee($settings['address_fa'])
            ->assertSee($settings['contact_note_fa'])
            ->assertSee($settings['licensing_fa'])
            ->assertDontSee($settings['address_en'])
            ->assertHeaderMissing('Set-Cookie');

        $this->get('/en/guides')->assertOk()
            ->assertSee($settings['address_en'])
            ->assertSee($settings['contact_note_en'])
            ->assertSee($settings['licensing_en'])
            ->assertDontSee($settings['licensing_en'], escape: false)
            ->assertDontSee($settings['licensing_fa'])
            ->assertHeaderMissing('Set-Cookie');

        Livewire::test(StudioSettings::class)
            ->assertFormSet(['email' => $settings['email'], 'licensing_en' => $settings['licensing_en']])
            ->fillForm(['licensing_en' => '', 'phone_numbers' => []])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->get('/en')->assertOk()->assertDontSee('Licensing')->assertDontSee('href="tel:', escape: false);
        $this->get('/')->assertOk()->assertSee($settings['licensing_fa']);
        $this->assertFalse(Setting::read('test.other_setting', true));
    }

    public function test_staff_can_manage_social_links_for_both_public_locales(): void
    {
        Setting::write('studio.public_information', ['email' => 'studio@example.com']);
        $this->actingAs(User::factory()->create(['is_staff' => true]));
        Filament::setCurrentPanel(Filament::getPanel('studio'));

        $socialLinks = [
            ['label' => 'Instagram', 'label_fa' => 'اینستاگرام', 'url' => 'https://www.instagram.com/zagh/'],
            ['label' => 'Studio <community>', 'label_fa' => null, 'url' => 'https://community.example.com/zagh'],
        ];

        Livewire::test(StudioSettings::class)
            ->assertFormSet(['email' => 'studio@example.com'])
            ->fillForm(['social_links' => $socialLinks])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame($socialLinks, Setting::studioInformation()['social_links']);

        $this->get('/')->assertOk()
            ->assertSee('شبکه‌های اجتماعی')
            ->assertSeeInOrder(['اینستاگرام', 'Studio <community>'])
            ->assertDontSee('Studio <community>', escape: false)
            ->assertHeaderMissing('Set-Cookie');

        $this->get('/en/guides')->assertOk()
            ->assertSee('Social links')
            ->assertSeeInOrder(['Instagram', 'Studio <community>'])
            ->assertSee('data-social-icon="link"', escape: false)
            ->assertSee('href="https://www.instagram.com/zagh/"', escape: false)
            ->assertSee('href="https://community.example.com/zagh"', escape: false)
            ->assertDontSee('اینستاگرام')
            ->assertHeaderMissing('Set-Cookie');

        Livewire::test(StudioSettings::class)
            ->fillForm(['social_links' => []])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->get('/en')->assertOk()
            ->assertDontSee('Social links')
            ->assertDontSee('community.example.com')
            ->assertSee('studio@example.com');
    }

    public function test_staff_cannot_save_social_links_with_non_web_urls(): void
    {
        $this->actingAs(User::factory()->create(['is_staff' => true]));
        Filament::setCurrentPanel(Filament::getPanel('studio'));

        Livewire::test(StudioSettings::class)
            ->fillForm(['social_links' => [
                ['label' => 'Instagram', 'url' => 'ftp://example.com/zagh'],
                ['label' => 'Community', 'url' => 'javascript:alert(1)'],
                ['label' => '', 'url' => ''],
            ]])
            ->call('save')
            ->assertHasFormErrors([
                'social_links.0.url' => 'url',
                'social_links.1.url' => 'url',
                'social_links.2.label' => 'required',
                'social_links.2.url' => 'required',
            ]);

        $this->assertNull(Setting::read(Setting::STUDIO_PUBLIC_INFORMATION));
    }

    public function test_staff_can_save_platform_identifiers_as_footer_links_with_brand_icons(): void
    {
        $this->actingAs(User::factory()->create(['is_staff' => true]));
        Filament::setCurrentPanel(Filament::getPanel('studio'));

        $profiles = [
            'instagram' => '@zagh.studio',
            'telegram' => 'zagh_channel',
            'discord' => 'Zagh-Invite',
            'youtube' => '@زاغ',
            'tiktok' => 'zagh.studio',
            'facebook' => 'zagh.studio',
            'x' => '@zagh_studio',
            'whatsapp' => '+989123456789',
        ];

        Livewire::test(StudioSettings::class)
            ->fillForm(['social_profiles' => $profiles])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertSee('کد دعوت سرور دیسکورد');

        $this->assertSame($profiles, Setting::read(Setting::STUDIO_PUBLIC_INFORMATION)['social_profiles']);

        $footer = $this->get('/en/guides')->assertOk()->assertHeaderMissing('Set-Cookie');
        foreach ([
            'instagram' => 'https://www.instagram.com/zagh.studio',
            'telegram' => 'https://t.me/zagh_channel',
            'discord' => 'https://discord.gg/Zagh-Invite',
            'youtube' => 'https://www.youtube.com/@%D8%B2%D8%A7%D8%BA',
            'tiktok' => 'https://www.tiktok.com/@zagh.studio',
            'facebook' => 'https://www.facebook.com/zagh.studio',
            'x' => 'https://x.com/zagh_studio',
            'whatsapp' => 'https://wa.me/989123456789',
        ] as $platform => $url) {
            $footer->assertSee('href="'.$url.'"', escape: false)
                ->assertSee('data-social-icon="'.$platform.'"', escape: false);
        }

        $this->get('/')->assertOk()->assertSee('>تلگرام</bdi>', escape: false);

        Livewire::test(StudioSettings::class)
            ->fillForm(['social_profiles' => ['instagram' => 'https://www.instagram.com/zagh', 'discord' => 'invite/Zagh-Invite']])
            ->call('save')
            ->assertHasFormErrors(['social_profiles.instagram' => 'regex', 'social_profiles.discord' => 'regex']);

        $this->assertSame($profiles, Setting::read(Setting::STUDIO_PUBLIC_INFORMATION)['social_profiles']);

        Livewire::test(StudioSettings::class)
            ->fillForm(['social_profiles' => ['telegram' => '']])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->get('/en')->assertOk()->assertDontSee('href="https://t.me/zagh_channel"', escape: false)
            ->assertSee('href="https://discord.gg/Zagh-Invite"', escape: false);
    }

    public function test_staff_can_upload_and_remove_a_custom_footer_icon(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create(['is_staff' => true]));
        Filament::setCurrentPanel(Filament::getPanel('studio'));

        $link = ['label' => 'Studio community', 'url' => 'https://community.example.com/zagh'];

        Livewire::test(StudioSettings::class)
            ->fillForm(['social_links' => [[...$link, 'icon' => [UploadedFile::fake()->image('logo.png', 80, 80)]]]])
            ->call('save')
            ->assertHasNoFormErrors();

        $icon = Setting::read(Setting::STUDIO_PUBLIC_INFORMATION)['social_links'][0]['icon'];
        Storage::disk('local')->assertExists($icon);
        $this->assertSame('webp', pathinfo($icon, PATHINFO_EXTENSION));
        $url = route('social.icon', ['file' => basename($icon)]);

        $this->get('/en')->assertOk()->assertSee('src="'.$url.'"', escape: false);
        $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/webp')->assertHeaderMissing('Set-Cookie');

        Livewire::test(StudioSettings::class)
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame($icon, Setting::read(Setting::STUDIO_PUBLIC_INFORMATION)['social_links'][0]['icon']);

        Livewire::test(StudioSettings::class)
            ->fillForm(['social_links' => [[...$link, 'icon' => []]]])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->get($url)->assertNotFound();
        $this->get('/en')->assertOk()->assertDontSee($url)->assertSee('data-social-icon="link"', escape: false);
    }

    public function test_footer_rejects_unsupported_icon_uploads_and_unrelated_file_paths(): void
    {
        Storage::fake('local')->put('originals/private.png', 'private');
        $this->actingAs(User::factory()->create(['is_staff' => true]));
        Filament::setCurrentPanel(Filament::getPanel('studio'));

        $link = ['label' => 'Community', 'url' => 'https://community.example.com'];
        Livewire::test(StudioSettings::class)
            ->fillForm(['social_links' => [
                [...$link, 'icon' => [UploadedFile::fake()->create('icon.svg', 1, 'image/svg+xml')]],
                [...$link, 'icon' => ['originals/private.png']],
                [...$link, 'icon' => [UploadedFile::fake()->image('wide.png', 513, 80)]],
            ]])
            ->call('save')
            ->assertHasFormErrors(['social_links.0.icon', 'social_links.1.icon', 'social_links.2.icon']);

        $this->assertNull(Setting::read(Setting::STUDIO_PUBLIC_INFORMATION));
    }
}
