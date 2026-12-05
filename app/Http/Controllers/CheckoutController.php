<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Support\CheckoutCart;
use App\Support\PhoneNumber;
use App\Support\StoreOrderService;
use App\Support\StoreSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    public function show(Request $request, CheckoutCart $cart, CustomerOtpController $otp): View|RedirectResponse
    {
        $selected = $request->query('collection');
        if (is_string($selected) && ctype_digit($selected)) {
            return to_route(app()->getLocale().'.store.cart.confirm', ['collection' => $selected, 'next' => 'checkout']);
        }

        if ($request->boolean('edit')) {
            $request->session()->forget('checkout.review');
        }

        $settings = StoreSettings::checkout();
        $quote = $cart->quote();
        if ($quote['removed']) {
            return to_route(app()->getLocale().'.store.cart')->with('store_status', __('store.cart_removed_unavailable'));
        }

        $review = $this->savedReview($request);
        if ($review && (! $quote['available'] || $cart->signature($quote, $settings) !== $review['signature'])) {
            $request->session()->forget('checkout.review');
            $review = null;
            $request->session()->flash('store_status', __('store.quote_changed'));
        }

        /** @var ?Customer $customer */
        $customer = Auth::guard('customer')->user();

        $details = $this->savedDetails($request);

        return view('studio.store.checkout', [
            'quote' => $quote,
            'shipping' => $settings['shipping_toman'],
            'acceptingOrders' => StoreSettings::acceptsOrders($settings),
            'practice' => $settings['demo'],
            'review' => $review,
            'customer' => $customer,
            'address' => $details['address'] ?? $customer?->address ?? ['recipient' => $customer?->name],
            'customization' => $details['customization'] ?? null,
            'saveAddress' => $details['save_address'] ?? true,
            'challengePhone' => $customer ? null : $otp->pendingPhone($request),
        ]);
    }

    public function review(Request $request, CheckoutCart $cart): RedirectResponse
    {
        $details = $request->validate([
            ...self::addressRules(),
            'customization' => ['nullable', 'string', 'max:1000'],
            'save_address' => ['sometimes', 'boolean'],
        ], attributes: Arr::dot(__('store.attributes')));
        $settings = StoreSettings::checkout();
        $quote = $cart->quote();

        if (! StoreSettings::acceptsOrders($settings) || ! $quote['available']) {
            throw ValidationException::withMessages(['checkout' => __('store.quote_changed')]);
        }

        $details['save_address'] = $request->boolean('save_address');
        $details['address']['postal_code'] = PhoneNumber::dialString($details['address']['postal_code']);
        $request->session()->put('checkout.details', Crypt::encryptString(json_encode($details, JSON_THROW_ON_ERROR)));
        $request->session()->put('checkout.review', [
            'token' => (string) Str::uuid(),
            'signature' => $cart->signature($quote, $settings),
            'expires' => now()->addHour()->timestamp,
        ]);

        return to_route(app()->getLocale().'.store.checkout');
    }

    public function place(Request $request, CheckoutCart $cart, StoreOrderService $orders): RedirectResponse
    {
        $data = $request->validate(['token' => ['required', 'uuid']]);
        /** @var ?Customer $customer */
        $customer = Auth::guard('customer')->user();
        if (! $customer) {
            return to_route(app()->getLocale().'.store.checkout');
        }

        $existing = $customer->orders()->where('checkout_token', $data['token'])->first();
        if ($existing) {
            return to_route(app()->getLocale().'.store.order', $existing);
        }

        $review = $this->savedReview($request);
        if (! $review || $review['token'] !== $data['token']) {
            throw ValidationException::withMessages(['checkout' => __('store.quote_changed')]);
        }

        $order = $orders->place($customer, $cart, $review);
        $request->session()->forget('checkout');

        $message = match (true) {
            filled($order->customization) => 'store.custom_order_registered',
            (bool) ($order->payment->instructions['demo'] ?? false) => 'store.practice_order_registered',
            default => 'store.order_registered',
        };

        return to_route(app()->getLocale().'.store.order', $order)->with('store_status', __($message));
    }

    public static function addressRules(): array
    {
        return [
            'address' => ['required', 'array:recipient,province,city,street,postal_code'],
            'address.recipient' => ['required', 'string', 'max:120'],
            'address.province' => ['required', 'string', 'max:100'],
            'address.city' => ['required', 'string', 'max:100'],
            'address.street' => ['required', 'string', 'max:600'],
            'address.postal_code' => ['required', 'string', 'regex:/\A[\p{Nd}]{10}\z/u'],
        ];
    }

    private function savedReview(Request $request): ?array
    {
        $review = $request->session()->get('checkout.review');
        $details = $this->savedDetails($request);
        if (! $review || ! $details || $review['expires'] <= now()->timestamp) {
            return null;
        }

        return [
            'token' => $review['token'],
            'signature' => $review['signature'],
            'address' => $details['address'],
            'customization' => $details['customization'] ?? null,
            'save_address' => (bool) ($details['save_address'] ?? false),
        ];
    }

    private function savedDetails(Request $request): ?array
    {
        $encrypted = $request->session()->get('checkout.details');

        return $encrypted ? json_decode(Crypt::decryptString($encrypted), true, flags: JSON_THROW_ON_ERROR) : null;
    }
}
