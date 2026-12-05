<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderPayment;
use App\Models\OrderStatus;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Order> */
class OrderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'number' => (string) Str::ulid(),
            'checkout_token' => (string) Str::uuid(),
            'status' => OrderStatus::AwaitingReceipt,
            'locale' => 'fa',
            'subtotal_toman' => 100_000,
            'shipping_toman' => 20_000,
            'total_toman' => 120_000,
            'shipping_address' => [
                'recipient' => fake()->name(),
                'province' => 'تهران',
                'city' => 'تهران',
                'street' => fake()->streetAddress(),
                'postal_code' => fake()->numerify('##########'),
            ],
            'payment_expires_at' => now()->addDay(),
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Order $order): void {
            $order->payment()->create([
                'method' => OrderPayment::CARD_TRANSFER,
                'instructions' => ['card_number' => '1234567890123456', 'cardholder' => 'Fixture'],
            ]);
            $order->conversation()->create([
                'customer_id' => $order->customer_id,
                'reference' => 'order:'.$order->number,
            ]);
        });
    }
}
