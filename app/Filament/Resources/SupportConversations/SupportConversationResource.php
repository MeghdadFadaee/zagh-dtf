<?php

namespace App\Filament\Resources\SupportConversations;

use App\Filament\Resources\SupportConversations\Pages\ListSupportConversations;
use App\Filament\Resources\SupportConversations\Pages\ViewSupportConversation;
use App\Models\SupportConversation;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Facades\Filament;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class SupportConversationResource extends Resource
{
    protected static ?string $model = SupportConversation::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static ?int $navigationSort = 6;

    public static function getModelLabel(): string
    {
        return __('store.support');
    }

    public static function getPluralModelLabel(): string
    {
        return __('store.admin.support');
    }

    public static function canViewAny(): bool
    {
        return Filament::auth()->user()?->canAccessPanel(Filament::getCurrentOrDefaultPanel()) ?? false;
    }

    public static function canView(Model $record): bool
    {
        return self::canViewAny();
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort(fn ($query) => $query->orderByDesc('needs_reply')->orderByDesc('updated_at'))
            ->columns([
                TextColumn::make('customer.phone')->label(__('store.attributes.phone'))->searchable(),
                TextColumn::make('order.number')->label(__('store.admin.order_label'))
                    ->formatStateUsing(fn (string $state): string => '#'.substr($state, -8))->placeholder(__('store.support')),
                TextColumn::make('needs_reply')->label(__('store.admin.needs_reply'))->badge()
                    ->formatStateUsing(fn (?bool $state): string => __($state ? 'store.admin.needs_reply' : 'store.admin.no_reply_pending'))
                    ->color(fn (?bool $state): string => $state ? 'warning' : 'gray')->sortable(),
                TextColumn::make('updated_at')->label(__('admin.dashboard.last_updated'))->dateTime()->sortable(),
            ])->filters([
                TernaryFilter::make('needs_reply')->label(__('store.admin.needs_reply')),
            ])->recordActions([ViewAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSupportConversations::route('/'),
            'view' => ViewSupportConversation::route('/{record}'),
        ];
    }
}
