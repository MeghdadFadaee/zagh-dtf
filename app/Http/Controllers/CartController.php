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
        $data = $this->cartViewData($cart, pruneUnavailable: true);
        if ($data['quote']['removed']) {
            session()->now('store_status', __('store.cart_removed_unavailable'));
        }

        return view('studio.store.cart', $data);
    }

    public function preview(CheckoutCart $cart): View
    {
        return view('studio.store.cart-preview', $this->cartViewData($cart, pruneUnavailable: false));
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

    public function update(Request $request, CheckoutCart $cart, int $collection): RedirectResponse|JsonResponse
    {
        $currentQuantity = $cart->quantityFor($collection);
        if ($request->has('current_quantity')) {
            $expected = $request->validate([
                'current_quantity' => ['required', 'integer', 'min:1', 'max:'.CheckoutCart::MAX_QUANTITY],
            ], attributes: ['current_quantity' => __('store.quantity')])['current_quantity'];

            if ($currentQuantity !== (int) $expected) {
                return $this->updated($request, $cart, __('store.cart_quantity_changed'));
            }
        }

        if ($request->boolean('remove')) {
            $cart->quantity($collection, 0);

            return $this->updated($request, $cart, __('store.cart_removed'));
        }

        $step = $request->has('step')
            ? $request->validate(['step' => ['required', 'in:increase,decrease']], attributes: ['step' => __('store.quantity')])['step']
            : null;

        if ($step === 'decrease' && $currentQuantity > 0) {
            $cart->quantity($collection, max(1, $currentQuantity - 1));

            return $this->updated($request, $cart, __('store.cart_updated'));
        }

        $quantity = $step === null
            ? (int) $request->validate([
                'quantity' => ['required', 'integer', 'min:1', 'max:'.CheckoutCart::MAX_QUANTITY],
            ], attributes: Arr::dot(__('store.attributes')))['quantity']
            : $currentQuantity + 1;
        $product = Collection::published()->find($collection);
        if ($currentQuantity === 0 || ! $product?->isForSale() || $quantity > CheckoutCart::MAX_QUANTITY
            || ($product->stock !== null && $quantity > $product->stock)) {
            $errors = ['quantity' => __('store.item_unavailable')];
            if ($request->expectsJson()) {
                throw ValidationException::withMessages($errors);
            }

            return to_route(app()->getLocale().'.store.cart')->withErrors($errors);
        }

        $cart->quantity($collection, $quantity);

        return $this->updated($request, $cart, __('store.cart_updated'));
    }

    private function updated(Request $request, CheckoutCart $cart, string $message): RedirectResponse|JsonResponse
    {
        if (! $request->expectsJson()) {
            return to_route(app()->getLocale().'.store.cart')->with('store_status', $message);
        }

        $data = $this->cartViewData($cart, pruneUnavailable: false);

        return response()->json([
            'message' => $message,
            'preview' => view('studio.store.cart-preview', $data)->render(),
            ...($request->header('X-Cart-Page') === '1' ? ['page' => view('studio.store.cart-content', $data)->render()] : []),
        ]);
    }

    private function cartViewData(CheckoutCart $cart, bool $pruneUnavailable): array
    {
        $settings = StoreSettings::checkout();

        return [
            'locale' => app()->getLocale(),
            'quote' => $cart->quote(pruneUnavailable: $pruneUnavailable),
            'shipping' => $settings['shipping_toman'],
            'acceptingOrders' => StoreSettings::acceptsOrders($settings),
            'practice' => $settings['demo'],
        ];
    }
}
