<?php

namespace App\Filament\Resources\SupportConversations\Pages;

use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\SupportConversations\SupportConversationResource;
use App\Models\SupportConversation;
use App\Models\User;
use App\Support\StoreOrderService;
use App\Support\SupportMessageAttachments;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\ValidationException;

class ViewSupportConversation extends ViewRecord
{
    protected static string $resource = SupportConversationResource::class;

    public function getTitle(): string
    {
        return $this->getRecord()->order_id ? __('store.support_order') : __('store.support');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            View::make('filament.store.conversation')->viewData(fn (): array => [
                'conversation' => $this->getRecord()->load('customer'),
                'messages' => $this->getRecord()->messages()->with('attachments')->latest('id')->simplePaginate(25, pageName: 'messages'),
            ]),
        ]);
    }

    protected function getHeaderActions(): array
    {
        /** @var SupportConversation $conversation */
        $conversation = $this->getRecord();

        return [
            Action::make('order')->label(__('store.admin.order_label'))
                ->authorize(fn (): bool => SupportConversationResource::canView($conversation))
                ->visible(fn (): bool => $conversation->order_id !== null)
                ->url(fn (): ?string => $conversation->order ? OrderResource::getUrl('view', ['record' => $conversation->order]) : null),
        ];
    }

    public function replyAction(): Action
    {
        /** @var SupportConversation $conversation */
        $conversation = $this->getRecord();

        return Action::make('reply')
            ->label(__('store.admin.reply'))->icon(Heroicon::OutlinedPaperAirplane)
            ->authorize(fn (): bool => SupportConversationResource::canView($conversation))
            ->schema([
                Textarea::make('body')->label(__('store.attributes.body'))->trim()->maxLength(2000),
                FileUpload::make('attachments')->label(__('store.attachments'))->multiple()
                    ->disk('local')->visibility('private')->storeFiles(false)->previewable(false)
                    ->acceptedFileTypes(array_keys(SupportMessageAttachments::TYPES))
                    ->maxFiles(SupportMessageAttachments::MAX_FILES)->maxSize(SupportMessageAttachments::maxFileKilobytes())
                    ->helperText(SupportMessageAttachments::hint()),
            ])
            ->action(function (array $data, StoreOrderService $orders, Action $action) use ($conversation): void {
                $staff = Filament::auth()->user();
                abort_unless($staff instanceof User, 403);
                try {
                    $files = SupportMessageAttachments::validated($data['attachments'] ?? []);
                    $orders->message($conversation, $data['body'] ?? '', $staff, $files);
                } catch (ValidationException $exception) {
                    Notification::make()->title($exception->validator->errors()->first())->danger()->send();
                    $action->halt();
                }

                Notification::make()->title(__('store.message_sent'))->success()->send();
                $this->redirect(SupportConversationResource::getUrl('view', ['record' => $conversation]));
            });
    }
}
