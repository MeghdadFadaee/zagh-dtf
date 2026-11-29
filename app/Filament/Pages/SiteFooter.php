<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use App\Support\CatalogImage;
use App\Support\SocialLinks;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Computed;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Throwable;

class SiteFooter extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    protected static ?int $navigationSort = 40;

    protected string $view = 'filament.pages.site-footer';

    public ?array $data = [];

    public function getTitle(): string
    {
        return __('admin.footer.title');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.footer.title');
    }

    public static function canAccess(): bool
    {
        return Filament::auth()->user()?->canAccessPanel(Filament::getCurrentOrDefaultPanel()) ?? false;
    }

    public function mount(): void
    {
        $this->form->fill(Setting::read(Setting::STUDIO_PUBLIC_INFORMATION, []));
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('admin.footer.contact'))
                ->description(__('admin.footer.contact_hint'))
                ->schema([
                    TextInput::make('email')->label(__('admin.footer.email'))->email()->trim()->maxLength(254)
                        ->extraInputAttributes(['dir' => 'ltr']),
                    TextInput::make('postal_code')->label(__('admin.footer.postal_code'))->trim()->maxLength(32)
                        ->extraInputAttributes(['dir' => 'ltr']),
                    Repeater::make('phone_numbers')
                        ->label(__('admin.footer.phone_numbers'))
                        ->simple(TextInput::make('number')->label(__('admin.footer.phone_number'))->tel()->trim()->required()->maxLength(40)
                            ->telRegex('/\A\+?[\p{Nd}(). -]*\p{Nd}[\p{Nd}(). -]*\z/u')
                            ->extraInputAttributes(['dir' => 'ltr']))
                        ->defaultItems(0)
                        ->addActionLabel(__('admin.footer.add_phone_number'))
                        ->columnSpanFull(),
                ])->columns(2),
            Section::make(__('admin.footer.social_links'))
                ->schema([
                    ...$this->socialProfileFields(),
                    Repeater::make('social_links')
                        ->label(__('admin.footer.additional_links'))
                        ->schema([
                            TextInput::make('label')->label(__('admin.footer.social_link_label'))->trim()->required()->maxLength(80)
                                ->extraInputAttributes(['dir' => 'auto']),
                            TextInput::make('label_fa')->label(__('admin.footer.social_link_label_fa'))->trim()->maxLength(80)
                                ->extraInputAttributes(['lang' => 'fa', 'dir' => 'rtl']),
                            TextInput::make('url')->label(__('admin.footer.social_link_url'))->url()->rule('url:http,https')
                                ->trim()->required()->maxLength(2048)
                                ->extraInputAttributes(['dir' => 'ltr'])
                                ->columnSpanFull(),
                            FileUpload::make('icon')->label(__('admin.footer.social_link_icon'))
                                ->helperText(__('admin.footer.social_link_icon_hint'))
                                ->image()->acceptedFileTypes(CatalogImage::MIME_TYPES)->maxSize(512)
                                ->rule('dimensions:max_width=512,max_height=512')
                                ->disk('local')->visibility('private')->storeFiles(false)
                                ->preventFilePathTampering(allowFilePathUsing: fn (string $file): bool => in_array($file, $this->savedSocialIconPaths, true))
                                ->columnSpanFull(),
                        ])
                        ->columns(2)
                        ->defaultItems(0)
                        ->reorderableWithButtons()
                        ->addActionLabel(__('admin.footer.add_social_link'))
                        ->columnSpanFull(),
                ])->columns(2),
            Tabs::make(__('admin.footer.languages'))->tabs([
                Tab::make(__('admin.languages.fa'))->schema($this->localizedFields('fa', 'rtl')),
                Tab::make(__('admin.languages.en'))->schema($this->localizedFields('en', 'ltr')),
            ]),
        ])->statePath('data');
    }

    /** @return list<string> */
    #[Computed]
    public function savedSocialIconPaths(): array
    {
        return SocialLinks::iconPaths(Setting::read(Setting::STUDIO_PUBLIC_INFORMATION, []));
    }

    public function save(CatalogImage $images): void
    {
        $data = $this->form->getState();
        $createdIcons = [];

        try {
            foreach ($data['social_links'] as $index => $link) {
                $upload = $link['icon'] ?? null;

                if ($upload instanceof TemporaryUploadedFile) {
                    $icon = $images->prepareFromPath($upload->getRealPath(), SocialLinks::ICON_DIRECTORY, 'data.social_links')['path'];
                    $createdIcons[] = $icon;
                    $data['social_links'][$index]['icon'] = $icon;
                } elseif ($upload === null) {
                    unset($data['social_links'][$index]['icon']);
                }
            }

            Setting::write(Setting::STUDIO_PUBLIC_INFORMATION, $data);
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($createdIcons);

            throw $exception;
        }

        if ($createdIcons !== []) {
            unset($this->savedSocialIconPaths);
            $this->form->fill($data);
        }

        Notification::make()->title(__('admin.footer.saved'))->success()->send();
    }

    /** @return list<TextInput> */
    private function socialProfileFields(): array
    {
        $fields = [];

        foreach (SocialLinks::PLATFORMS as $platform => [$prefix, $pattern]) {
            $fields[] = TextInput::make("social_profiles.$platform")
                ->label(__("admin.footer.social_profiles.$platform"))
                ->prefix($prefix)
                ->extraAttributes(['dir' => 'ltr'])
                ->trim()->maxLength(100)->regex($pattern)
                ->extraInputAttributes(['autocapitalize' => 'none', 'spellcheck' => 'false']);
        }

        return $fields;
    }

    private function localizedFields(string $locale, string $direction): array
    {
        $attributes = ['lang' => $locale, 'dir' => $direction];

        return [
            Textarea::make("address_$locale")->label(__('admin.footer.address'))->trim()->rows(2)->maxLength(500)
                ->extraInputAttributes($attributes),
            Textarea::make("contact_note_$locale")->label(__('admin.footer.contact_note'))->trim()->rows(2)->maxLength(500)
                ->helperText(__('admin.footer.contact_note_hint'))
                ->extraInputAttributes($attributes),
            Textarea::make("licensing_$locale")->label(__('admin.footer.licensing'))->trim()->rows(3)->maxLength(3000)
                ->extraInputAttributes($attributes),
        ];
    }
}
