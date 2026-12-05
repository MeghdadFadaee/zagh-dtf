<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use App\Models\StoreSms;
use App\Support\AndroidSmsGateway;
use App\Support\PhoneNumber;
use App\Support\StoreSettings as CheckoutSettings;
use BackedEnum;
use Closure;
use Filament\Facades\Filament;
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
use Illuminate\Support\Arr;

class StoreSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCreditCard;

    protected static ?int $navigationSort = 41;

    protected string $view = 'filament.pages.store-settings';

    public ?array $data = [];

    public ?array $smsData = [];

    public ?array $policyData = [];

    public function getTitle(): string
    {
        return __('store.admin.store_settings');
    }

    public static function getNavigationLabel(): string
    {
        return __('store.admin.store_settings');
    }

    public static function canAccess(): bool
    {
        return Filament::auth()->user()?->canAccessPanel(Filament::getCurrentOrDefaultPanel()) ?? false;
    }

    public function mount(): void
    {
        $this->form->fill(CheckoutSettings::checkout());
        $this->smsForm->fill(['recipients' => CheckoutSettings::adminSmsRecipients()]);
        $this->policyForm->fill(Setting::read(CheckoutSettings::SHOPPING_POLICIES_KEY, []));
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('store.payment'))->description(__('store.admin.settings_hint'))->schema([
                TextInput::make('card_number')->label(__('store.card_number'))->trim()
                    ->regex('/\A[\p{Nd} -]+\z/u')->maxLength(24)->requiredWith('cardholder')
                    ->rule(fn () => function (string $attribute, mixed $value, Closure $fail): void {
                        $cardNumber = PhoneNumber::dialString((string) $value);
                        if (strlen($cardNumber) !== 16 || $cardNumber === '0000000000000000') {
                            $fail(__('store.admin.card_invalid'));
                        }
                    })
                    ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? PhoneNumber::dialString($state) : null)
                    ->extraInputAttributes(['dir' => 'ltr', 'inputmode' => 'numeric']),
                TextInput::make('cardholder')->label(__('store.cardholder'))->trim()->maxLength(120)->requiredWith('card_number'),
                TextInput::make('shipping_toman')->label(__('store.shipping'))->suffix(__('store.toman'))
                    ->integer()->minValue(0)->maxValue(1000000000),
            ])->columns(2),
        ])->statePath('data');
    }

    public function save(): void
    {
        abort_unless(self::canAccess(), 403);
        Setting::write(CheckoutSettings::KEY, Arr::only(
            $this->form->getState(), ['card_number', 'cardholder', 'shipping_toman'],
        ));
        Notification::make()->title(__('admin.settings.saved'))->success()->send();
    }

    public function smsForm(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('store.admin.sms_recipients_heading'))
                ->description(__('store.admin.sms_recipients_hint'))
                ->schema([
                    Repeater::make('recipients')->hiddenLabel()
                        ->simple(TextInput::make('phone')->label(__('store.attributes.phone'))->tel()->required()->maxLength(40)
                            ->telRegex('/\A\+?[\p{Nd}(). -]*\p{Nd}[\p{Nd}(). -]*\z/u')
                            ->rule(fn () => function (string $attribute, mixed $value, Closure $fail): void {
                                $phone = PhoneNumber::internationalMobile((string) $value);
                                if (! $phone || $phone === CheckoutSettings::LEGACY_DEMO_PHONE) {
                                    $fail(__('store.invalid_phone'));
                                }
                            })
                            ->extraInputAttributes(['dir' => 'ltr', 'placeholder' => '09…']))
                        ->defaultItems(0)->maxItems(10)
                        ->addActionLabel(__('store.admin.sms_add_recipient')),
                ]),
        ])->statePath('smsData');
    }

    public function saveSms(): void
    {
        abort_unless(self::canAccess(), 403);

        $data = $this->smsForm->getState();
        $recipients = array_map(PhoneNumber::internationalMobile(...), $data['recipients'] ?? []);
        CheckoutSettings::saveAdminSmsRecipients($recipients);
        $this->smsForm->fill(['recipients' => CheckoutSettings::adminSmsRecipients()]);

        Notification::make()->title(__('store.admin.sms_recipients_saved'))->success()->send();
    }

    public function policyForm(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('store.help.title'))->description(__('store.help.admin_hint'))->schema([
                Tabs::make(__('admin.settings.languages'))->tabs([
                    Tab::make(__('admin.languages.fa'))->schema($this->policyFields('fa', 'rtl')),
                    Tab::make(__('admin.languages.en'))->schema($this->policyFields('en', 'ltr')),
                ]),
            ]),
        ])->statePath('policyData');
    }

    public function savePolicies(): void
    {
        abort_unless(self::canAccess(), 403);
        Setting::write(CheckoutSettings::SHOPPING_POLICIES_KEY, $this->policyForm->getState());
        Notification::make()->title(__('admin.settings.saved'))->success()->send();
    }

    /** @return list<Textarea> */
    private function policyFields(string $locale, string $direction): array
    {
        return [
            Textarea::make('delivery_'.$locale)->label(__('store.help.delivery_timing'))->trim()->maxLength(1000)
                ->extraInputAttributes(['lang' => $locale, 'dir' => $direction]),
            Textarea::make('returns_'.$locale)->label(__('store.help.returns'))->trim()->maxLength(3000)
                ->extraInputAttributes(['lang' => $locale, 'dir' => $direction]),
        ];
    }

    protected function getViewData(): array
    {
        return [
            'smsConfigured' => app(AndroidSmsGateway::class)->configured(),
            'smsCounts' => StoreSms::query()->selectRaw('state, count(*) as total')->groupBy('state')->pluck('total', 'state'),
        ];
    }
}
