<?php

namespace App\Support;

use App\Models\Order;
use App\Models\OrderEvent;
use App\Models\OrderMessage;
use App\Models\StoreSms;
use App\Models\SupportConversation;
use Illuminate\Support\Facades\DB;

use function Illuminate\Support\defer;

class StoreSmsNotifications
{
    public function __construct(private AndroidSmsGateway $gateway) {}

    public function order(Order $order, OrderEvent $event): void
    {
        $customer = $order->customer;
        $reference = '#'.substr($order->number, -8);
        $message = fn (string $locale): string => __('store.sms.order', [
            'number' => $reference,
            'status' => $event->status->label($locale),
        ], $locale);

        $recipients = [$customer->phone => $message($order->locale)]
            + array_fill_keys(StoreSettings::adminSmsRecipients(), $message('fa'));
        $this->queue('order:'.$event->id, $recipients);
    }

    public function support(SupportConversation $conversation, OrderMessage $message): void
    {
        $customer = $conversation->customer;
        $recipients = $message->from_staff ? [$customer->phone] : StoreSettings::adminSmsRecipients();
        $body = __('store.sms.support', locale: $message->from_staff ? $customer->locale : 'fa');

        $this->queue('support:'.$message->id, array_fill_keys($recipients, $body));
    }

    public function dispatchPending(int $limit = 20): int
    {
        if (! $this->gateway->configured()) {
            return 0;
        }

        StoreSms::query()->where('state', 'sending')->where('updated_at', '<', now()->subMinutes(15))
            ->update(['state' => 'uncertain']);

        return $this->dispatchIds(StoreSms::query()->where('state', 'pending')->oldest('id')->limit($limit)->pluck('id')->all());
    }

    /** @param array<string, string> $recipients */
    private function queue(string $event, array $recipients): void
    {
        unset($recipients[StoreSettings::LEGACY_DEMO_PHONE]);

        $ids = [];
        foreach ($recipients as $recipient => $body) {
            $sms = StoreSms::query()->firstOrCreate(
                ['event_key' => $event.':'.hash_hmac('sha256', $recipient, config('app.key'))],
                ['recipient' => $recipient, 'body' => $body, 'state' => 'pending'],
            );

            if ($sms->wasRecentlyCreated) {
                $ids[] = $sms->id;
            }
        }

        if ($ids !== []) {
            DB::afterCommit(function () use ($ids): void {
                defer(fn () => $this->dispatchIds($ids));
            });
        }
    }

    /** @param list<int> $ids */
    private function dispatchIds(array $ids): int
    {
        if (! $this->gateway->configured()) {
            return 0;
        }

        $submitted = 0;
        $pending = StoreSms::query()->whereKey($ids)->where('state', 'pending')->orderBy('id')->get();

        foreach ($pending as $sms) {
            $claimed = StoreSms::query()->whereKey($sms->id)->where('state', 'pending')->update(['state' => 'sending']);
            if ($claimed === 1) {
                $sms->update($this->gateway->send($sms->recipient, $sms->body));
                $submitted++;
            }
        }

        return $submitted;
    }
}
