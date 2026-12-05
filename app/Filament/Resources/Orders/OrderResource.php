<?php

namespace App\Filament\Resources\Orders;

use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Models\Order;
use App\Models\OrderPayment;
use App\Models\OrderStatus;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Facades\Filament;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\TextSize;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    protected static ?int $navigationSort = 5;

    protected static ?string $recordTitleAttribute = 'number';

    public static function getModelLabel(): string
    {
        return __('store.admin.order_label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('store.orders');
    }

    public static function canViewAny(): bool
    {
        return Filament::auth()->user()?->canAccessPanel(Filament::getCurrentOrDefaultPanel()) ?? false;
    }

    public static function canView(Model $record): bool
    {
        return self::canViewAny();
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(['default' => 1, 'lg' => 3])
                ->schema([
                    Section::make(__('store.order_summary'))
                        ->icon(Heroicon::OutlinedShoppingBag)
                        ->schema([
                            TextEntry::make('status')->label(__('store.admin.order_status'))
                                ->formatStateUsing(fn (OrderStatus $state): string => $state->label())
                                ->badge(),
                            TextEntry::make('total_toman')->label(__('store.total'))
                                ->numeric(locale: 'fa')->suffix(' '.__('store.toman'))
                                ->size(TextSize::Large)->weight(FontWeight::Bold),
                            RepeatableEntry::make('items')->label(__('store.cart_items'))
                                ->schema([
                                    TextEntry::make('name_fa')->label(__('store.admin.collection')),
                                    TextEntry::make('quantity')->label(__('store.quantity'))->numeric(locale: 'fa'),
                                    TextEntry::make('unit_price_toman')->label(__('store.admin.unit_price'))
                                        ->numeric(locale: 'fa')->suffix(' '.__('store.toman')),
                                ])->columns(['default' => 1, 'sm' => 3])->columnSpanFull(),
                            TextEntry::make('subtotal_toman')->label(__('store.subtotal'))->numeric(locale: 'fa')->suffix(' '.__('store.toman')),
                            TextEntry::make('shipping_toman')->label(__('store.shipping'))->numeric(locale: 'fa')->suffix(' '.__('store.toman')),
                            TextEntry::make('customization_toman')->label(__('store.customization_cost'))->numeric(locale: 'fa')
                                ->suffix(' '.__('store.toman'))->visible(fn (Order $record): bool => filled($record->customization)),
                        ])->columns(['default' => 1, 'sm' => 2])->columnSpan(['default' => 1, 'lg' => 2]),
                    Section::make(__('store.admin.receipt_private'))
                        ->icon(Heroicon::OutlinedCreditCard)
                        ->schema([
                            TextEntry::make('payment.method')->label(__('store.payment_method'))
                                ->formatStateUsing(fn (string $state): string => match ($state) {
                                    OrderPayment::CARD_TRANSFER => __('store.card_transfer'),
                                    default => $state,
                                }),
                            TextEntry::make('demo_order')->label(__('store.admin.demo_order'))
                                ->state(__('store.admin.demo_order'))->hiddenLabel()->badge()->color('warning')
                                ->visible(fn (Order $record): bool => (bool) ($record->payment?->instructions['demo'] ?? false)),
                            TextEntry::make('payment.submitted_at')->label(__('store.admin.receipt_submitted_at'))
                                ->dateTime("\u{2066}Y/m/d H:i\u{2069}", timezone: 'Asia/Tehran')->placeholder(__('store.admin.receipt_missing')),
                            TextEntry::make('payment.receipt_text')->label(__('store.attributes.receipt_text'))
                                ->formatStateUsing(fn (string $state): HtmlString => new HtmlString(nl2br(e($state))))
                                ->extraAttributes(['style' => 'overflow-wrap: anywhere'])
                                ->visible(fn (Order $record): bool => filled($record->payment?->receipt_text)),
                        ])->footer([
                            Action::make('downloadReceipt')->label(__('store.receipt_download'))
                                ->icon(Heroicon::OutlinedArrowDownTray)
                                ->url(fn (Order $record): string => route('studio.order.receipt', $record))
                                ->visible(fn (Order $record): bool => filled($record->payment?->receipt_image)),
                        ]),
                    Section::make(__('store.delivery'))
                        ->icon(Heroicon::OutlinedTruck)
                        ->schema([
                            TextEntry::make('shipping_address.recipient')->label(__('store.attributes.address.recipient')),
                            TextEntry::make('customer.phone')->label(__('store.attributes.phone'))
                                ->formatStateUsing(fn (string $state): string => "\u{2066}".$state."\u{2069}"),
                            TextEntry::make('shipping_address.province')->label(__('store.attributes.address.province')),
                            TextEntry::make('shipping_address.city')->label(__('store.attributes.address.city')),
                            TextEntry::make('shipping_address.postal_code')->label(__('store.attributes.address.postal_code')),
                            TextEntry::make('tracking_code')->label(__('store.tracking'))->visible(fn (Order $record): bool => filled($record->tracking_code)),
                            TextEntry::make('shipping_address.street')->label(__('store.attributes.address.street'))->columnSpanFull()
                                ->formatStateUsing(fn (string $state): HtmlString => new HtmlString(nl2br(e($state))))
                                ->extraAttributes(['style' => 'overflow-wrap: anywhere']),
                            TextEntry::make('customization')->label(__('store.customization'))->columnSpanFull()
                                ->visible(fn (Order $record): bool => filled($record->customization))
                                ->formatStateUsing(fn (string $state): HtmlString => new HtmlString(nl2br(e($state))))
                                ->extraAttributes(['style' => 'overflow-wrap: anywhere']),
                        ])->columns(['default' => 1, 'sm' => 2])->columnSpan(['default' => 1, 'lg' => 2]),
                    Section::make(__('store.timeline'))->icon(Heroicon::OutlinedClock)->schema([
                        RepeatableEntry::make('events')->label(__('store.timeline'))->hiddenLabel()
                            ->state(fn (Order $record) => $record->events->reverse()->values())
                            ->schema([
                                TextEntry::make('status')->label(__('store.admin.order_status'))->hiddenLabel()
                                    ->formatStateUsing(fn (OrderStatus $state): string => $state->label())->badge(),
                                TextEntry::make('created_at')->label(__('store.admin.event_time'))->hiddenLabel()->size(TextSize::Small)
                                    ->dateTime("\u{2066}Y/m/d H:i\u{2069}", timezone: 'Asia/Tehran'),
                                TextEntry::make('note')->label(__('store.admin.note'))->hiddenLabel()
                                    ->formatStateUsing(fn (string $state): HtmlString => new HtmlString(nl2br(e($state))))
                                    ->extraAttributes(['style' => 'overflow-wrap: anywhere'])
                                    ->hidden(fn (?string $state): bool => blank($state)),
                            ])->placeholder(__('store.admin.no_order_events')),
                    ]),
                ])->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('number')->label(__('store.admin.order_label'))->formatStateUsing(fn (string $state): string => '#'.substr($state, -8))->searchable(),
                TextColumn::make('customer.phone')->label(__('store.attributes.phone'))->searchable(),
                TextColumn::make('status')->label(__('store.admin.order_status'))
                    ->formatStateUsing(fn (OrderStatus $state): string => $state->label())->badge(),
                TextColumn::make('total_toman')->label(__('store.total'))->numeric(locale: 'fa')->suffix(' '.__('store.toman')),
                TextColumn::make('created_at')->label(__('admin.dashboard.last_updated'))->dateTime()->sortable(),
            ])->filters([
                SelectFilter::make('status')->label(__('store.admin.order_status'))->options(
                    collect(OrderStatus::cases())->mapWithKeys(fn (OrderStatus $status): array => [$status->value => $status->label()])->all(),
                ),
            ])->recordActions([ViewAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOrders::route('/'),
            'view' => ViewOrder::route('/{record}'),
        ];
    }
}
