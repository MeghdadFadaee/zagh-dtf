<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\SupportConversations\SupportConversationResource;
use App\Models\Order;
use App\Models\OrderStatus;
use App\Models\User;
use App\Support\StoreOrderService;
use App\Support\StoreSettings;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;

class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    #[Locked]
    public int $reviewedRevision;

    public function mount(int|string $record): void
    {
        parent::mount($record);
        $this->reviewedRevision = $this->getRecord()->status_revision;
    }

    public function getRecordTitle(): string
    {
        return "\u{2066}#".substr($this->getRecord()->number, -8)."\u{2069}";
    }

    public function getTitle(): string
    {
        return __('store.order', ['number' => $this->getRecordTitle()]);
    }

    public function getSubheading(): ?string
    {
        $order = $this->getRecord();

        if ($order->customer->phone === StoreSettings::LEGACY_DEMO_PHONE) {
            return __('store.admin.legacy_demo_sms');
        }

        return ($order->payment?->instructions['demo'] ?? false) ? __('store.admin.demo_sms_enabled') : null;
    }

    protected function getHeaderActions(): array
    {
        /** @var Order $order */
        $order = $this->getRecord();

        return [
            Action::make('conversation')
                ->label(__('store.support_order'))
                ->authorize(fn (): bool => OrderResource::canView($order))
                ->url(fn (): string => SupportConversationResource::getUrl('view', ['record' => $order->conversation])),
            Action::make('advance')
                ->label(__('store.admin.status_action'))
                ->authorize(fn (): bool => OrderResource::canView($order))
                ->visible(fn (): bool => $order->status->staffTransitions() !== [])
                ->schema([
                    Select::make('status')->label(__('store.admin.order_status'))->live()->required()
                        ->options(fn (): array => collect($order->status->staffTransitions())->mapWithKeys(
                            fn (OrderStatus $status): array => [
                                $status->value => $status === OrderStatus::AwaitingReceipt
                                    ? __('store.admin.confirm_customization')
                                    : $status->label(),
                            ],
                        )->all()),
                    Textarea::make('note')->label(__('store.admin.note'))->trim()->maxLength(1000)
                        ->required(fn (Get $get): bool => in_array($get('status'), [OrderStatus::ReceiptRejected->value, OrderStatus::AwaitingReceipt->value], true)),
                    TextInput::make('tracking')->label(__('store.tracking'))->trim()->maxLength(120)
                        ->visible(fn (Get $get): bool => $get('status') === OrderStatus::Shipped->value)->required(),
                    TextInput::make('customization_toman')->label(__('store.customization_cost'))->suffix(__('store.toman'))
                        ->visible(fn (Get $get): bool => $get('status') === OrderStatus::AwaitingReceipt->value)
                        ->integer()->minValue(0)->maxValue(1000000000)->default(0),
                ])
                ->action(function (array $data, StoreOrderService $orders, Action $action) use ($order): void {
                    $staff = Filament::auth()->user();
                    abort_unless($staff instanceof User, 403);
                    if ($order->status_revision !== $this->reviewedRevision) {
                        Notification::make()->title(__('store.status_changed'))->danger()->send();
                        $action->halt();
                    }

                    try {
                        $orders->advance(
                            $order,
                            OrderStatus::from($data['status']),
                            $staff,
                            $data['note'] ?? null,
                            $data['tracking'] ?? null,
                            (int) ($data['customization_toman'] ?? 0),
                        );
                    } catch (ValidationException $exception) {
                        Notification::make()->title($exception->validator->errors()->first())->danger()->send();
                        $action->halt();
                    }

                    Notification::make()->title(__('store.admin.status_updated'))->success()->send();
                    $this->redirect(OrderResource::getUrl('view', ['record' => $order]));
                }),
        ];
    }
}
