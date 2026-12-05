<?php

namespace App\Http\Controllers;

use App\Models\Collection;
use App\Support\CheckoutCart;
use App\Support\StoreSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

class CartController extends Controller
{
    public function show(CheckoutCart $cart): View
    {
        $settings = StoreSettings::checkout();
        $quote = $cart->quote();
        if ($quote['removed']) {
            session()->now('store_status', __('store.cart_removed_unavailable'));
        }

        return view('studio.store.cart', [
            'quote' => $quote,
            'shipping' => $settings['shipping_toman'],
            'acceptingOrders' => StoreSettings::acceptsOrders($settings),
            'practice' => $settings['demo'],
        ]);
    }

    public function confirm(Request $request, int $collection): View|JsonResponse
    {
        $product = Collection::published()->findOrFail($collection);
        if ($request->expectsJson()) {
            return response()->json(['token' => $request->session()->token()]);
        }

        return view('studio.store.add-to-cart', [
            'collection' => $product,
            'buyNow' => $request->query('next') === 'checkout',
        ]);
    }

    public function add(Request $request, CheckoutCart $cart, int $collection): RedirectResponse
    {
        $product = Collection::published()->findOrFail($collection);
        $buyNow = $request->query('next') === 'checkout';

        try {
            $cart->add($product, $buyNow);
        } catch (ValidationException $exception) {
            return to_route(app()->getLocale().'.store.cart')->withErrors($exception->errors());
        }

        return to_route(app()->getLocale().($buyNow ? '.store.checkout' : '.store.cart'))
            ->with('store_status', __('store.cart_added', ['collection' => $product->text('name')]));
    }

    public function update(Request $request, CheckoutCart $cart, int $collection): RedirectResponse
    {
        if ($request->boolean('remove')) {
            $cart->quantity($collection, 0);

            return to_route(app()->getLocale().'.store.cart')->with('store_status', __('store.cart_removed'));
        }

        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:'.CheckoutCart::MAX_QUANTITY],
        ], attributes: Arr::dot(__('store.attributes')));

        $product = Collection::published()->find($collection);
        if (! $product?->isForSale() || ! $cart->contains($collection)
            || ($product->stock !== null && $data['quantity'] > $product->stock)) {
            return to_route(app()->getLocale().'.store.cart')->withErrors(['quantity' => __('store.item_unavailable')]);
        }

        $cart->quantity($collection, (int) $data['quantity']);

        return to_route(app()->getLocale().'.store.cart')->with('store_status', __('store.cart_updated'));
    }
}
