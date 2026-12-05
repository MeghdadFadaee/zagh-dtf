<x-filament-panels::page>
    <form class="fi-sc-form" wire:submit="save">
        {{ $this->form }}
        <div>
            <x-filament::button type="submit">{{ __('admin.settings.save') }}</x-filament::button>
        </div>
    </form>
    <form class="fi-sc-form" wire:submit="savePolicies">
        {{ $this->policyForm }}
        <div>
            <x-filament::button type="submit">{{ __('store.help.save_policies') }}</x-filament::button>
        </div>
    </form>
    <form class="fi-sc-form" wire:submit="saveSms">
        {{ $this->smsForm }}
        <div>
            <x-filament::button type="submit">{{ __('store.admin.sms_save_recipients') }}</x-filament::button>
        </div>
    </form>
    <x-filament::section>
        <x-slot name="heading">{{ __('store.admin.sms_activity') }}</x-slot>
        <p>{{ __($smsConfigured ? 'store.admin.sms_configured' : 'store.admin.sms_unconfigured') }}</p>
        <ul>
            @foreach (['pending', 'sending', 'accepted', 'failed', 'uncertain'] as $state)
                <li>{{ __('store.admin.sms_state.'.$state) }} · {{ \Illuminate\Support\Number::format($smsCounts[$state] ?? 0, locale: app()->getLocale()) }}</li>
            @endforeach
        </ul>
    </x-filament::section>
</x-filament-panels::page>
