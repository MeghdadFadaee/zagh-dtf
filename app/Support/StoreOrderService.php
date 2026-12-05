<?php

namespace App\Support;

use App\Models\Collection;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderPayment;
use App\Models\OrderStatus;
use App\Models\SupportConversation;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class StoreOrderService
{
    public const RECEIPT_HOURS = 48;

    public function __construct(private StoreSmsNotifications $notifications) {}

    public function place(Customer $customer, CheckoutCart $cart, array $review): Order
    {
        if ($customer->phone === StoreSettings::LEGACY_DEMO_PHONE) {
            throw ValidationException::withMessages(['checkout' => __('store.legacy_demo_sign_in')]);
        }

        return DB::transaction(function () use ($customer, $cart, $review): Order {
            $existing = $customer->orders()->where('checkout_token', $review['token'])->first();
            if ($existing) {
                return $existing;
            }

            $settings = StoreSettings::checkout();
            $quote = $cart->quote();
            if (! StoreSettings::acceptsOrders($settings) || ! $quote['available']
                || $cart->signature($quote, $settings) !== $review['signature']) {
                throw ValidationException::withMessages(['checkout' => __('store.quote_changed')]);
            }

            $status = filled($review['customization']) ? OrderStatus::CustomizationReview : OrderStatus::AwaitingReceipt;
            $order = $customer->orders()->create([
                'number' => (string) Str::ulid(),
                'checkout_token' => $review['token'],
                'status' => $status,
                'locale' => app()->getLocale(),
                'subtotal_toman' => $quote['subtotal'],
                'shipping_toman' => $settings['shipping_toman'],
                'total_toman' => $quote['subtotal'] + $settings['shipping_toman'],
                'shipping_address' => $review['address'],
                'customization' => $review['customization'],
                'payment_expires_at' => $status === OrderStatus::AwaitingReceipt ? now()->addHours(self::RECEIPT_HOURS) : null,
            ]);

            foreach ($quote['items'] as $item) {
                $collection = $item['collection'];
                $quantity = $item['quantity'];
                $reserved = $collection->stock !== null;
                if ($reserved && Collection::published()->whereKey($collection->id)
                    ->where('price_toman', $collection->price_toman)->where('stock', '>=', $quantity)
                    ->decrement('stock', $quantity) !== 1) {
                    throw ValidationException::withMessages(['checkout' => __('store.quote_changed')]);
                }

                $order->items()->create([
                    'collection_id' => $collection->id,
                    'name_fa' => $collection->name_fa,
                    'name_en' => $collection->name_en,
                    'quantity' => $quantity,
                    'unit_price_toman' => $collection->price_toman,
                    'stock_reserved' => $reserved,
                ]);
            }

            $order->payment()->create([
                'method' => OrderPayment::CARD_TRANSFER,
                'instructions' => [
                    'card_number' => $settings['card_number'], 'cardholder' => $settings['cardholder'], 'demo' => $settings['demo'],
                ],
            ]);
            $order->conversation()->create([
                'customer_id' => $customer->id,
                'reference' => 'order:'.$order->number,
            ]);

            if ($review['save_address']) {
                $customer->update(['name' => $review['address']['recipient'], 'address' => $review['address']]);
            }

            $this->record($order, $status);

            return $order;
        }, attempts: 3);
    }

    public function submitReceipt(Order $order, ?string $text, ?string $image): void
    {
        try {
            $oldImage = DB::transaction(function () use ($order, $text, $image): ?string {
                if (! $order->status->acceptsReceipt() || ! $order->payment_expires_at?->isFuture()) {
                    $this->invalidStatus();
                }

                $this->change($order, OrderStatus::UnderReview, deadline: true);
                $payment = $order->payment()->where('method', OrderPayment::CARD_TRANSFER)->firstOrFail();
                $oldImage = $payment->receipt_image;
                $payment->update(['receipt_text' => $text, 'receipt_image' => $image, 'submitted_at' => now()]);
                $this->record($order, OrderStatus::UnderReview);

                return $oldImage;
            }, attempts: 3);
        } catch (Throwable $exception) {
            if ($image) {
                Storage::disk('local')->delete($image);
            }

            throw $exception;
        }

        if ($oldImage) {
            Storage::disk('local')->delete($oldImage);
        }
    }

    public function advance(
        Order $order,
        OrderStatus $status,
        User $staff,
        ?string $note = null,
        ?string $tracking = null,
        int $customizationPrice = 0,
    ): void {
        abort_unless($staff->is_staff, 403);

        if (! in_array($status, $order->status->staffTransitions(), true)) {
            $this->invalidStatus();
        }

        if ($status === OrderStatus::Shipped && blank($tracking)) {
            throw ValidationException::withMessages(['status' => __('store.tracking_required')]);
        }

        if ($status === OrderStatus::ReceiptRejected && blank($note)) {
            throw ValidationException::withMessages(['status' => __('store.rejection_required')]);
        }

        if ($status === OrderStatus::AwaitingReceipt && blank($note)) {
            throw ValidationException::withMessages(['status' => __('store.customization_note_required')]);
        }

        $this->transition($order, $status, $staff, $note, $tracking, customizationPrice: $customizationPrice);
    }

    public function cancel(Order $order): void
    {
        if ($order->status === OrderStatus::CustomizationReview) {
            $this->transition($order, OrderStatus::Cancelled);

            return;
        }
        if (! $order->status->acceptsReceipt() || ! $order->payment_expires_at?->isFuture()) {
            $this->invalidStatus();
        }

        $this->transition($order, OrderStatus::Cancelled, deadline: true);
    }

    public function expirePending(): void
    {
        Order::query()->whereIn('status', [OrderStatus::AwaitingReceipt->value, OrderStatus::ReceiptRejected->value])
            ->where('payment_expires_at', '<=', now())->eachById(function (Order $order): void {
                try {
                    $this->transition($order, OrderStatus::Expired);
                } catch (ValidationException) {
                    // Another request advanced this order after the batch selected it.
                }
            });
    }

    /** @param list<UploadedFile> $files */
    public function message(SupportConversation $conversation, string $body, ?User $staff = null, array $files = []): void
    {
        abort_if($staff && ! $staff->is_staff, 403);

        if (blank($body) && $files === []) {
            throw ValidationException::withMessages(['body' => __('store.message_or_attachment')]);
        }

        $attachments = $files === [] ? [] : app(SupportMessageAttachments::class)->store($files);

        try {
            DB::transaction(function () use ($conversation, $body, $staff, $attachments): void {
                $conversation->update(['needs_reply' => $staff === null, 'updated_at' => now()]);
                $message = $conversation->messages()->create([
                    'body' => $body,
                    'from_staff' => $staff !== null,
                    'user_id' => $staff?->id,
                ]);
                $message->attachments()->createMany($attachments);
                $this->notifications->support($conversation, $message);
            }, attempts: 3);
        } catch (Throwable $exception) {
            Storage::disk('local')->delete(array_column($attachments, 'path'));

            throw $exception;
        }
    }

    private function transition(
        Order $order,
        OrderStatus $status,
        ?User $staff = null,
        ?string $note = null,
        ?string $tracking = null,
        bool $deadline = false,
        int $customizationPrice = 0,
    ): void {
        DB::transaction(function () use ($order, $status, $staff, $note, $tracking, $deadline, $customizationPrice): void {
            $this->change($order, $status, $tracking, $deadline, $customizationPrice);

            if ($status === OrderStatus::Cancelled || $status === OrderStatus::Expired) {
                foreach ($order->items()->where('stock_reserved', true)->whereNotNull('collection_id')->get() as $item) {
                    Collection::query()->whereKey($item->collection_id)->whereNotNull('stock')->increment('stock', $item->quantity);
                }
            }

            $this->record($order, $status, $staff, $note);
        }, attempts: 3);
    }

    private function change(
        Order $order,
        OrderStatus $status,
        ?string $tracking = null,
        bool $deadline = false,
        int $customizationPrice = 0,
    ): void {
        $updates = [
            'status' => $status->value,
            'payment_expires_at' => $status->acceptsReceipt() ? now()->addHours(self::RECEIPT_HOURS) : null,
        ];
        if ($status === OrderStatus::AwaitingReceipt) {
            $updates['customization_toman'] = $customizationPrice;
            $updates['total_toman'] = $order->subtotal_toman + $order->shipping_toman + $customizationPrice;
        }

        if ($tracking !== null) {
            $updates['tracking_code'] = $tracking;
        }

        $changed = Order::query()->whereKey($order->id)->where('status_revision', $order->status_revision)->where('status', $order->status->value)
            ->when($deadline, fn ($query) => $query->where('payment_expires_at', '>', now()))
            ->when($status === OrderStatus::Expired, fn ($query) => $query->where('payment_expires_at', '<=', now()))
            ->increment('status_revision', 1, $updates);

        if ($changed !== 1) {
            $this->invalidStatus();
        }
    }

    private function record(Order $order, OrderStatus $status, ?User $staff = null, ?string $note = null): void
    {
        $event = $order->events()->create(['status' => $status, 'user_id' => $staff?->id, 'note' => $note]);
        $this->notifications->order($order, $event);
    }

    private function invalidStatus(): never
    {
        throw ValidationException::withMessages(['status' => __('store.status_changed')]);
    }
}
