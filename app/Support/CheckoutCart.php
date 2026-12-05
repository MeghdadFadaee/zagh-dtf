<?php

namespace App\Support;

use App\Models\Collection;
use Illuminate\Contracts\Session\Session;
use Illuminate\Validation\ValidationException;

class CheckoutCart
{
    public const MAX_QUANTITY = 50;

    public const MAX_COLLECTIONS = 20;

    public function __construct(private Session $session) {}

    public function add(Collection $collection, bool $buyNow = false): void
    {
        $cart = $this->session->get('checkout.cart', []);
        $current = $cart[$collection->id] ?? 0;
        $quantity = $buyNow ? max(1, $current) : $current + 1;

        if (! $collection->isForSale() || ($collection->stock !== null && $quantity > $collection->stock)) {
            throw ValidationException::withMessages(['cart' => __('store.item_unavailable')]);
        }

        if ($quantity > self::MAX_QUANTITY || ($current === 0 && count($cart) >= self::MAX_COLLECTIONS)) {
            throw ValidationException::withMessages(['cart' => __('store.cart_limit')]);
        }

        $this->quantity($collection->id, $quantity);
    }

    public function quantityFor(int $id): int
    {
        return $this->session->get('checkout.cart', [])[$id] ?? 0;
    }

    public function quantity(int $id, int $quantity): void
    {
        $cart = $this->session->get('checkout.cart', []);
        if (($cart[$id] ?? 0) === $quantity) {
            return;
        }

        if ($quantity === 0) {
            unset($cart[$id]);
        } elseif (isset($cart[$id]) || count($cart) < self::MAX_COLLECTIONS) {
            $cart[$id] = $quantity;
        }

        $this->session->put('checkout.cart', $cart);
        $this->session->forget('checkout.review');
    }

    /**
     * @return array{items: list<array{collection: Collection, quantity: int, available: bool}>, subtotal: int, available: bool, removed: bool}
     */
    public function quote(bool $pruneUnavailable = true): array
    {
        $cart = $this->session->get('checkout.cart', []);
        $collections = Collection::published()->whereKey(array_keys($cart))->get()->keyBy('id');
        $items = [];
        $subtotal = 0;
        $available = $cart !== [];
        $removed = false;

        foreach ($cart as $id => $quantity) {
            $collection = $collections->get($id);
            if (! $collection) {
                if ($pruneUnavailable) {
                    $this->quantity($id, 0);
                    $removed = true;
                }
                $available = false;

                continue;
            }

            $fits = $collection->isForSale() && ($collection->stock === null || $quantity <= $collection->stock);
            $items[] = ['collection' => $collection, 'quantity' => $quantity, 'available' => $fits];
            $subtotal += $quantity * ($collection->price_toman ?? 0);
            $available = $available && $fits;
        }

        return compact('items', 'subtotal', 'available', 'removed');
    }

    public function signature(array $quote, array $settings): string
    {
        return hash('sha256', json_encode([
            array_map(fn (array $item): array => [$item['collection']->id, $item['collection']->price_toman, $item['quantity']], $quote['items']),
            $settings,
        ], JSON_THROW_ON_ERROR));
    }
}
