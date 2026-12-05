<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Support\AndroidSmsGateway;
use App\Support\PhoneNumber;
use App\Support\StoreSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class CustomerOtpController extends Controller
{
    private const CHALLENGE = 'customer_otp';

    public function show(Request $request): View|RedirectResponse
    {
        $destination = $this->destination($request);
        if (Auth::guard('customer')->check()) {
            return to_route($this->successRoute($destination));
        }

        return view('studio.store.login', [
            'destination' => $destination,
            'challengePhone' => $this->pendingPhone($request),
        ]);
    }

    public function send(Request $request, AndroidSmsGateway $gateway): RedirectResponse
    {
        $data = $request->validate(['phone' => ['required', 'string', 'max:40']], attributes: Arr::dot(__('store.attributes')));
        $destination = $this->destination($request);
        if (Auth::guard('customer')->check()) {
            return to_route($this->successRoute($destination));
        }

        $phone = PhoneNumber::internationalMobile($data['phone']);
        if (! $phone || $phone === StoreSettings::LEGACY_DEMO_PHONE) {
            throw ValidationException::withMessages(['phone' => __('store.invalid_phone')]);
        }

        if (! $gateway->configured()) {
            throw ValidationException::withMessages(['phone' => __('store.sms_unavailable')]);
        }

        $key = $this->rateKey('send:'.$phone);
        if (RateLimiter::increment($key.':minute', 60) > 1
            || RateLimiter::increment($key.':hour', 3600) > 5
            || RateLimiter::increment($this->rateKey('send:'.$request->ip()), 600) > 12
            || RateLimiter::increment('store:otp:global', 60) > 60) {
            throw ValidationException::withMessages(['phone' => __('store.otp_limit')]);
        }

        $code = (string) random_int(100000, 999999);
        $result = $gateway->send($phone, __('store.sms.code', ['code' => $code]));
        if ($result['state'] !== 'accepted' && $result['state'] !== 'uncertain') {
            throw ValidationException::withMessages(['phone' => __('store.sms_unavailable')]);
        }

        $request->session()->put(self::CHALLENGE, [
            'phone' => $phone,
            'hash' => Hash::make($code),
            'expires' => now()->addMinutes(5)->timestamp,
            'attempts' => 0,
        ]);

        return to_route($this->codeRoute($destination), $this->codeParameters($destination))
            ->with('store_status', __($result['state'] === 'accepted' ? 'store.otp_sent' : 'store.otp_pending'));
    }

    public function verify(Request $request): RedirectResponse
    {
        $destination = $this->destination($request);
        if (Auth::guard('customer')->check()) {
            return to_route($this->successRoute($destination));
        }

        $data = $request->validate(['code' => ['required', 'string', 'max:20']], attributes: Arr::dot(__('store.attributes')));
        $challenge = $request->session()->get(self::CHALLENGE);
        if (! $this->pendingPhone($request)) {
            throw ValidationException::withMessages(['code' => __('store.otp_expired')]);
        }

        $challenge['attempts']++;
        $request->session()->put(self::CHALLENGE, $challenge);

        $phoneAttempts = RateLimiter::increment($this->rateKey('verify:'.$challenge['phone']), 900);
        $ipAttempts = RateLimiter::increment($this->rateKey('verify:'.$request->ip()), 900);
        $code = PhoneNumber::dialString($data['code']);
        if ($phoneAttempts > 15 || $ipAttempts > 40 || ! preg_match('/\A[\p{Nd}]{6}\z/u', $data['code'])
            || ! Hash::check($code, $challenge['hash'])) {
            throw ValidationException::withMessages(['code' => __('store.otp_invalid')]);
        }

        $customer = Customer::query()->firstOrCreate(['phone' => $challenge['phone']], ['locale' => app()->getLocale()]);
        if ($customer->locale !== app()->getLocale()) {
            $customer->update(['locale' => app()->getLocale()]);
        }

        Auth::guard('customer')->login($customer);
        $request->session()->forget(self::CHALLENGE);
        $request->session()->regenerateToken();

        return to_route($this->successRoute($destination));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('customer')->logout();
        $request->session()->forget([self::CHALLENGE, 'checkout']);
        $request->session()->regenerate(true);

        return to_route(app()->getLocale().'.home');
    }

    public function pendingPhone(Request $request): ?string
    {
        $challenge = $request->session()->get(self::CHALLENGE);
        if (! $challenge || $challenge['phone'] === StoreSettings::LEGACY_DEMO_PHONE
            || $challenge['expires'] <= now()->timestamp || $challenge['attempts'] >= 5) {
            $request->session()->forget(self::CHALLENGE);

            return null;
        }

        return $challenge['phone'];
    }

    private function destination(Request $request): string
    {
        return match ($request->input('next')) {
            'checkout' => 'checkout',
            'orders' => 'orders',
            'profile' => 'profile',
            'support' => 'support',
            default => 'account',
        };
    }

    private function successRoute(string $destination): string
    {
        return app()->getLocale().'.store.'.($destination === 'profile' ? 'profile.edit' : $destination);
    }

    private function codeRoute(string $destination): string
    {
        return $this->successRoute($destination === 'checkout' ? 'checkout' : 'login');
    }

    private function codeParameters(string $destination): array
    {
        return in_array($destination, ['orders', 'profile', 'support'], true) ? ['next' => $destination] : [];
    }

    private function rateKey(string $value): string
    {
        return 'store:otp:'.hash_hmac('sha256', $value, config('app.key'));
    }
}
