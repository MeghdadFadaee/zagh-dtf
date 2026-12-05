<?php

use App\Models\User;
use App\Support\AndroidSmsGateway;
use App\Support\StoreOrderService;
use App\Support\StoreSmsNotifications;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Validator;

Artisan::command('zagh:staff {email}', function (string $email): int {
    $name = $this->ask('Name');
    $password = $this->secret('Password (at least 12 characters)');
    $data = compact('name', 'email', 'password');
    $validator = Validator::make($data, [
        'name' => 'required|string|max:120',
        'email' => 'required|email|max:255|unique:users,email',
        'password' => 'required|string|min:12',
    ]);

    if ($validator->fails()) {
        $this->error($validator->errors()->first());

        return 1;
    }

    $user = new User($data);
    $user->forceFill(['is_staff' => true])->save();
    $this->info('Staff account ready.');

    return 0;
})->purpose('Create a Zagh staff account');

Artisan::command('zagh:sms-health', function (AndroidSmsGateway $gateway): int {
    if (! $gateway->configured()) {
        $this->error('Set GATEWAY_BASE_URL and GATEWAY_API_KEY before checking the gateway.');

        return 1;
    }

    try {
        $status = $gateway->healthStatus();
    } catch (ConnectionException $exception) {
        preg_match('/cURL error ([0-9]+)/', $exception->getMessage(), $match);
        $reason = match ($match[1] ?? null) {
            '6' => 'The gateway hostname could not be resolved.',
            '7' => 'The connection to the gateway could not be established.',
            '28' => 'The gateway connection timed out.',
            '60' => 'The gateway TLS certificate could not be verified.',
            default => 'The gateway health endpoint could not be reached.',
        };
        $this->error($reason);

        return 1;
    }

    if ($status < 200 || $status >= 300) {
        $this->error("The gateway health endpoint returned HTTP {$status}.");

        return 1;
    }

    $this->info('The Android SMS gateway health endpoint responded successfully.');

    return 0;
})->purpose('Check the Android SMS gateway without sending a message');

Artisan::command('zagh:store-sms', function (StoreSmsNotifications $notifications): void {
    $this->info('Processed '.$notifications->dispatchPending().' store SMS submissions.');
})->purpose('Submit pending store notifications to the Android SMS gateway');

Schedule::command('zagh:store-sms')->everyMinute()->withoutOverlapping(10);
Schedule::call(fn () => app(StoreOrderService::class)->expirePending())
    ->name('zagh:expire-store-orders')->everyFiveMinutes()->withoutOverlapping(10);
