@if ($challengePhone)
    <p class="store-otp-instructions" id="store-otp-instructions">{!! __('store.code_prompt', ['phone' => '<bdi dir="ltr">'.e($challengePhone).'</bdi>']) !!}</p>
    <form class="store-form" method="post" action="{{ route(app()->getLocale().'.store.otp.verify') }}">
        @csrf
        <input type="hidden" name="next" value="{{ $destination }}">
        <label>{{ __('store.otp_label') }}
            <input name="code" dir="ltr" inputmode="numeric" autocomplete="one-time-code" maxlength="6"
                   aria-describedby="store-otp-instructions" @if ($errors->has('code')) aria-invalid="true" @endif required>
        </label>
        <button class="button button-primary">{{ __('store.verify') }}</button>
    </form>
    <details class="store-otp-resend" @if ($errors->has('phone')) open @endif>
        <summary>{{ __('store.resend') }}</summary>
@endif
<form class="store-form" method="post" action="{{ route(app()->getLocale().'.store.otp.send') }}">
    @csrf
    <input type="hidden" name="next" value="{{ $destination }}">
    <label>{{ __('store.attributes.phone') }}
        <input name="phone" type="tel" dir="ltr" autocomplete="tel" value="{{ old('phone', $challengePhone) }}" maxlength="40"
               @if ($errors->has('phone')) aria-invalid="true" @endif required>
    </label>
    <button class="button {{ $challengePhone ? 'button-outline' : 'button-primary' }}">{{ __('store.send_code') }}</button>
</form>
@if ($challengePhone)</details>@endif
