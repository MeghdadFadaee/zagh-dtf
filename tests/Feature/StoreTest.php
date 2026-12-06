<?php

namespace Tests\Feature;

use App\Filament\Pages\StoreSettings as SettingsPage;
use App\Filament\Resources\Collections\Pages\EditCollection;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Filament\Resources\SupportConversations\Pages\ViewSupportConversation;
use App\Models\Collection;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderStatus;
use App\Models\Setting;
use App\Models\StoreSms;
use App\Models\SupportAttachment;
use App\Models\User;
use App\Support\StoreOrderService;
use App\Support\StoreSettings;
use Filament\Facades\Filament;
use Illuminate\Foundation\Http\Middleware\InvokeDeferredCallbacks;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as GatewayRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Defer\DeferredCallbackCollection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class StoreTest extends TestCase
{
    use RefreshDatabase;

    private const CUSTOMER_PHONE = '+989121234567';

    private const ADMIN_PHONE = '+989129876543';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->withoutMiddleware(InvokeDeferredCallbacks::class);
        Http::preventStrayRequests();
        Storage::fake('local');
        config([
            'services.android_sms_gateway.url' => 'https://sms.test',
            'services.android_sms_gateway.key' => 'fixture-key',
        ]);
        StoreSettings::saveAdminSmsRecipients([self::ADMIN_PHONE]);
        Setting::write(StoreSettings::KEY, [
            'card_number' => '1234567890123456',
            'cardholder' => 'Studio Fixture',
            'shipping_toman' => 30_000,
        ]);
    }

    public function test_guest_checks_out_past_otp_and_can_submit_receipt_once(): void
    {
        $collection = $this->collection();
        $this->get(route('en.collection', $collection->slug_en))
            ->assertOk()->assertHeaderMissing('Set-Cookie')->assertSee('Add to cart');
        $this->post(route('en.store.cart.add', ['collection' => $collection->id, 'next' => 'checkout']))
            ->assertRedirect(route('en.store.checkout'));
        $this->get(route('en.store.checkout'))->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('Delivery details')->assertSee('Card-to-card transfer')->assertDontSee('Studio Fixture');

        $this->patch(route('en.store.cart.update', $collection->id), ['quantity' => 2])->assertRedirect(route('en.store.cart'));
        $this->post(route('en.store.review'), ['address' => $this->address(), 'save_address' => 1])->assertRedirect();
        $token = session('checkout.review.token');
        $this->post(route('en.store.place'), compact('token'))->assertRedirect(route('en.store.checkout'));
        $this->assertDatabaseCount('orders', 0);
        $this->get(route('en.store.checkout'))->assertSee('Verify your mobile to place the order');

        $code = null;
        Http::fake(['sms.test/api/v1/sms/send' => function (GatewayRequest $request) use (&$code) {
            preg_match('/[0-9]{6}/', $request['message'], $matches);
            $code = $matches[0];

            return Http::response(['data' => ['id' => 'verification-fixture']], 202);
        }]);
        $this->post(route('en.store.otp.send'), ['phone' => '۰۹۱۲۱۲۳۴۵۶۷', 'next' => 'checkout'])
            ->assertRedirect(route('en.store.checkout'));
        Http::assertSent(fn (GatewayRequest $request): bool => $request->hasHeader('Authorization', 'Bearer fixture-key') && $request['to'] === self::CUSTOMER_PHONE);
        $this->assertNotSame($code, session('customer_otp.hash'));
        $this->from(route('en.store.checkout'))->post(route('en.store.otp.verify'), ['code' => '000000', 'next' => 'checkout'])
            ->assertSessionHasErrors('code')->assertSessionMissing('_old_input.code');
        $this->post(route('en.store.otp.verify'), ['code' => $code, 'next' => 'checkout'])
            ->assertRedirect(route('en.store.checkout'))->assertSessionMissing('customer_otp');
        $this->assertAuthenticated('customer');

        $this->post(route('en.store.place'), compact('token'))->assertRedirect();
        $order = Order::query()->sole();
        $this->post(route('en.store.place'), compact('token'))->assertRedirect(route('en.store.order', $order));
        $this->assertSame(230_000, $order->total_toman);
        $this->assertSame('1234567890', $order->shipping_address['postal_code']);
        $this->assertSame($order->shipping_address, $order->customer->address);
        $this->assertSame(1, $collection->fresh()->stock);
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('store_sms', 2);
        $this->get(route('en.store.order', $order))->assertOk()->assertSee('Studio Fixture')->assertSee('Submit receipt');
        $this->get(route('fa.store.order', $order))->assertOk()->assertSee('پرداخت کارت‌به‌کارت');

        $this->from(route('en.store.order', $order))->post(route('en.store.receipt', $order), [])->assertSessionHasErrors('receipt_text');
        $this->post(route('en.store.receipt', $order), [
            'receipt_image' => UploadedFile::fake()->image('receipt.png', 100, 100),
        ])->assertRedirect(route('en.store.order', $order));
        $this->assertSame(OrderStatus::UnderReview, $order->refresh()->status);
        Storage::disk('local')->assertExists($order->payment->receipt_image);
        $this->get(route('en.store.receipt.image', $order))->assertDownload('zagh-receipt.webp');
        $this->from(route('en.store.order', $order))->post(route('en.store.receipt', $order), ['receipt_text' => 'duplicate'])
            ->assertSessionHasErrors('status');
        $this->assertDatabaseCount('store_sms', 4);
    }

    public function test_shoppers_can_add_multiple_collections_and_manage_cart_across_locales(): void
    {
        $collection = $this->collection();
        $second = $collection->replicate()->fill([
            'slug_en' => 'second-collection',
            'slug_fa' => 'مجموعه-دوم',
            'name_en' => 'Second collection',
            'name_fa' => 'مجموعهٔ دوم',
            'price_toman' => 50000,
        ]);
        $second->save();

        $this->get(route('en.catalog'))->assertOk()->assertHeaderMissing('Set-Cookie')
            ->assertSee(route('en.store.cart'))->assertSee(route('en.store.cart.confirm', $collection->id));
        $this->get(route('en.store.cart.confirm', $collection->id))->assertOk()->assertSessionMissing('checkout.cart');
        $this->getJson(route('en.store.cart.confirm', $collection->id))->assertOk()
            ->assertJsonStructure(['token'])->assertSessionMissing('checkout.cart');

        $this->post(route('en.store.cart.add', $collection->id))->assertRedirect(route('en.store.cart'));
        $this->post(route('fa.store.cart.add', $second->id))->assertRedirect(route('fa.store.cart'));
        $this->post(route('en.store.cart.add', $collection->id))->assertRedirect(route('en.store.cart'));
        $this->get(route('en.store.cart'))->assertOk()
            ->assertSee('aria-label="Quantity for Second collection"', escape: false)->assertSee('280,000')->assertSee('Proceed to checkout');
        $this->get(route('fa.store.cart'))->assertOk()->assertSee('aria-label="تعداد برای مجموعهٔ دوم"', escape: false);

        $this->from(route('en.store.cart'))->patch(route('en.store.cart.update', $collection->id), ['quantity' => 4])
            ->assertSessionHasErrors('quantity')->assertSessionHas('checkout.cart.'.$collection->id, 2);
        $this->patch(route('en.store.cart.update', $collection->id), ['quantity' => 1])->assertRedirect(route('en.store.cart'));
        $this->patch(route('en.store.cart.update', $second->id), ['remove' => 1])->assertRedirect(route('en.store.cart'));
        $this->get(route('en.store.cart'))->assertDontSee('aria-label="Quantity for Second collection"', escape: false)->assertSee('130,000');
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_cart_preview_shows_only_the_current_session_in_both_languages(): void
    {
        $collection = $this->collection();

        $this->get(route('en.store.cart.preview'))
            ->assertOk()->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee('Your cart is empty')->assertDontSee(route('en.store.checkout'));

        $this->post(route('en.store.cart.add', $collection->id))->assertRedirect(route('en.store.cart'));
        $this->get(route('fa.catalog'))->assertOk()->assertHeaderMissing('Set-Cookie');
        $this->get(route('en.store.cart.preview'))
            ->assertOk()->assertSee('1 item')->assertSee('Test collection')
            ->assertSee('100,000 toman')->assertSee(route('en.store.checkout'));
        $this->get(route('fa.store.cart.preview'))
            ->assertOk()->assertSee('۱ کالا')->assertSee('مجموعهٔ آزمایشی')
            ->assertSee(route('fa.store.checkout'));
    }

    public function test_cart_preview_hides_unpublished_items_without_editing_the_cart_or_resetting_the_previous_page(): void
    {
        $collection = $this->collection();
        $cart = [$collection->id => 1];
        $previousUrl = route('en.store.cart');
        $collection->update(['published_at' => null]);

        $this->withSession(['checkout.cart' => $cart, '_previous.url' => $previousUrl])
            ->get(route('en.store.cart.preview'), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()->assertSee('Your cart is empty')->assertDontSee('Test collection')
            ->assertSessionHas('checkout.cart', $cart)
            ->assertSessionHas('_previous.url', $previousUrl);
    }

    public function test_cart_preview_updates_quantities_and_removes_items_with_refreshed_totals(): void
    {
        $collection = $this->collection();
        $updateUrl = route('en.store.cart.update', $collection->id);
        $this->post(route('en.store.cart.add', $collection->id))->assertRedirect(route('en.store.cart'));

        $updated = $this->patchJson($updateUrl, ['quantity' => 2], ['X-Cart-Page' => '1']);
        $updated->assertOk()->assertHeader('Cache-Control', 'no-store, private')
            ->assertJsonPath('message', 'Cart updated.')
            ->assertSessionHas('checkout.cart.'.$collection->id, 2);
        $this->assertStringContainsString('2 items', $updated->json('preview'));
        $this->assertStringContainsString('200,000 toman', $updated->json('preview'));
        $this->assertStringContainsString('230,000 toman', $updated->json('page'));

        $removed = $this->patchJson($updateUrl, ['remove' => 1], ['X-Cart-Page' => '1']);
        $removed->assertOk()->assertJsonPath('message', 'Collection removed.')
            ->assertSessionMissing('checkout.cart.'.$collection->id);
        $this->assertStringContainsString('Your cart is empty', $removed->json('preview'));
        $this->assertStringContainsString('Your cart is empty', $removed->json('page'));
    }

    public function test_cart_preview_rejects_quantities_above_stock_without_changing_the_basket(): void
    {
        $collection = $this->collection();
        $this->withSession(['checkout.cart' => [$collection->id => 1]]);

        $this->patchJson(route('en.store.cart.update', $collection->id), ['quantity' => 4])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('quantity')
            ->assertSessionHas('checkout.cart.'.$collection->id, 1);
    }

    public function test_cart_steppers_adjust_quantities_and_require_a_separate_removal_at_one(): void
    {
        $collection = $this->collection();
        $updateUrl = route('en.store.cart.update', $collection->id);
        $this->withSession(['checkout.cart' => [$collection->id => 1]]);

        $this->get(route('en.store.cart.preview'))->assertOk()
            ->assertSee('Remove Test collection')->assertDontSee('type="number"', escape: false);

        $increase = $this->patchJson($updateUrl, ['step' => 'increase', 'current_quantity' => 1]);
        $increase->assertOk()->assertSessionHas('checkout.cart.'.$collection->id, 2);
        $this->assertStringContainsString('Decrease quantity for Test collection', $increase->json('preview'));

        $this->patchJson($updateUrl, ['step' => 'increase', 'current_quantity' => 1])
            ->assertOk()->assertJsonPath('message', 'Your cart changed. Check the current quantity.')
            ->assertSessionHas('checkout.cart.'.$collection->id, 2);

        $decrease = $this->patchJson($updateUrl, ['step' => 'decrease', 'current_quantity' => 2]);
        $decrease->assertOk()->assertSessionHas('checkout.cart.'.$collection->id, 1);
        $this->assertStringContainsString('Remove Test collection', $decrease->json('preview'));

        $this->patchJson($updateUrl, ['step' => 'decrease', 'current_quantity' => 1])
            ->assertOk()->assertSessionHas('checkout.cart.'.$collection->id, 1);
        $this->patchJson($updateUrl, ['remove' => 1, 'current_quantity' => 1])
            ->assertOk()->assertSessionMissing('checkout.cart.'.$collection->id);
    }

    public function test_cart_stepper_allows_decreasing_when_stock_has_dropped_below_the_current_quantity(): void
    {
        $collection = $this->collection();
        $collection->update(['stock' => 1]);
        $updateUrl = route('fa.store.cart.update', $collection->id);
        $this->withSession(['checkout.cart' => [$collection->id => 3]]);

        $this->patchJson($updateUrl, ['step' => 'increase', 'current_quantity' => 3])
            ->assertUnprocessable()->assertSessionHas('checkout.cart.'.$collection->id, 3);
        $this->patchJson($updateUrl, ['step' => 'decrease', 'current_quantity' => 3])
            ->assertOk()->assertSessionHas('checkout.cart.'.$collection->id, 2);
        $this->patchJson($updateUrl, ['remove' => 1, 'current_quantity' => 1])
            ->assertOk()->assertSessionHas('checkout.cart.'.$collection->id, 2);
    }

    public function test_practice_checkout_verifies_a_real_mobile_and_submits_status_sms_without_a_destination_card(): void
    {
        Setting::write(StoreSettings::KEY, [
            'demo' => true, 'card_number' => '0000000000000000', 'cardholder' => 'Zagh Demo', 'shipping_toman' => 35000,
        ]);
        $this->assertFalse(StoreSettings::acceptsOrders(StoreSettings::checkout()));
        $this->app->detectEnvironment(fn (): string => 'local');
        $this->withHeader('Sec-Fetch-Site', 'same-origin');
        $this->withMiddleware(InvokeDeferredCallbacks::class);

        $code = null;
        Http::fake(['sms.test/api/v1/sms/send' => function (GatewayRequest $request) use (&$code) {
            if (preg_match('/verification code: ([0-9]{6})/', $request['message'], $matches)) {
                $code = $matches[1];
            }

            return Http::response(['data' => ['id' => 'practice-fixture']], 202);
        }]);

        $collection = $this->collection();
        $this->post(route('en.store.cart.add', ['collection' => $collection->id, 'next' => 'checkout']))->assertRedirect();
        $this->get(route('en.store.cart'))->assertSee('Simulated payment')->assertDontSee('Card-to-card transfer');
        $this->get(route('en.shopping-help'))->assertSee('No money changes hands.')->assertDontSee('see the card-to-card transfer details');
        $this->post(route('en.store.review'), ['address' => $this->address()])->assertRedirect();
        $this->get(route('en.store.checkout'))->assertSee('Test store')
            ->assertSee('Simulated payment')->assertDontSee('transfer the total to the card shown');
        $this->from(route('en.store.checkout'))->post(route('en.store.otp.send'), ['phone' => StoreSettings::LEGACY_DEMO_PHONE])
            ->assertSessionHasErrors('phone');
        $this->post(route('en.store.otp.send'), ['phone' => self::CUSTOMER_PHONE, 'next' => 'checkout'])->assertRedirect();
        $this->post(route('en.store.otp.verify'), ['code' => $code, 'next' => 'checkout'])->assertRedirect();
        $this->post(route('en.store.place'), ['token' => session('checkout.review.token')])->assertRedirect()
            ->assertSessionHas('store_status', __('store.practice_order_registered', locale: 'en'));

        $order = Order::query()->sole();
        $this->get(route('en.store.order', $order))->assertOk()->assertSee('practice order')
            ->assertSee('Simulated payment')->assertDontSee('Amount to transfer')->assertDontSee('Zagh Demo');
        $this->post(route('en.store.receipt', $order), ['receipt_text' => 'Sample receipt'])->assertRedirect();
        $this->assertSame(OrderStatus::UnderReview, $order->fresh()->status);

        $this->app->detectEnvironment(fn (): string => 'testing');
        $this->actingAs(User::factory()->create(['is_staff' => true]), 'web');
        Filament::setCurrentPanel(Filament::getPanel('studio'));
        Livewire::test(ViewOrder::class, ['record' => $order->number])
            ->assertSee(__('store.admin.demo_sms_enabled'))
            ->callAction('advance', ['status' => OrderStatus::Approved->value])
            ->assertHasNoActionErrors();
        $this->assertSame(OrderStatus::Approved, $order->fresh()->status);
        $this->assertDatabaseCount('store_sms', 6);
        app(DeferredCallbackCollection::class)->invoke();
        $this->assertSame(6, StoreSms::query()->where('state', 'accepted')->count());
        Http::assertSent(fn (GatewayRequest $request): bool => $request['to'] === self::CUSTOMER_PHONE && str_contains($request['message'], 'Payment approved'));
        Http::assertSent(fn (GatewayRequest $request): bool => $request['to'] === self::ADMIN_PHONE && str_contains($request['message'], OrderStatus::Approved->label('fa')));
        Http::assertSentCount(7);
        $this->get(route('en.store.cart'))->assertSee('Your cart is empty');
    }

    public function test_customer_cannot_access_another_order_or_staff_panel_and_can_update_profile(): void
    {
        $otherOrder = Order::factory()->create();
        $customer = Customer::factory()->create();

        $this->get(route('en.store.support'))->assertRedirect(route('en.store.login', ['next' => 'support']));
        $this->actingAs($customer, 'customer');
        $this->get(route('en.store.order', $otherOrder))->assertNotFound();
        $this->get(route('en.store.receipt.image', $otherOrder))->assertNotFound();
        $this->post(route('en.store.order.message', $otherOrder), ['body' => 'Unauthorized'])->assertNotFound();
        $this->get(route('studio.order.receipt', $otherOrder))->assertRedirect(route('filament.studio.auth.login'));
        $this->get(route('en.store.account'))->assertOk();
        $this->put(route('en.store.profile'), ['name' => 'New name', 'address' => $this->address()])
            ->assertRedirect(route('en.store.profile.edit'));
        $this->assertSame('New name', $customer->fresh()->name);
        $this->assertSame('1234567890', $customer->fresh()->address['postal_code']);
        $this->post(route('en.store.logout'))->assertRedirect(route('en.home'));
        $this->assertGuest('customer');
    }

    public function test_order_history_and_profile_are_private_direct_destinations(): void
    {
        $customer = Customer::factory()->create();
        $shipped = Order::factory()->for($customer)->create([
            'status' => OrderStatus::Shipped,
            'tracking_code' => 'EXAMPLE-TRACKING',
        ]);
        $awaitingPayment = Order::factory()->for($customer)->create();
        $unrelated = Order::factory()->create();

        $this->get(route('en.store.orders'))->assertRedirect(route('en.store.login', ['next' => 'orders']));
        $this->get(route('fa.store.profile.edit'))->assertRedirect(route('fa.store.login', ['next' => 'profile']));

        $this->actingAs($customer, 'customer');
        $this->get(route('en.store.orders'))
            ->assertOk()->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee(route('en.store.order', $shipped).'#shipment')
            ->assertSee('EXAMPLE-TRACKING')
            ->assertSee(route('en.store.order', $awaitingPayment).'#payment')
            ->assertDontSee(route('en.store.order', $unrelated));
        $this->get(route('en.store.order', $shipped))->assertOk()
            ->assertSee(route('en.store.orders'))
            ->assertSee('id="shipment"', escape: false);
        $this->get(route('fa.store.profile.edit'))->assertOk()
            ->assertSee('lang="fa" dir="rtl"', escape: false)
            ->assertSee(route('en.store.profile.edit'))
            ->assertSee(route('fa.store.logout'));
        $this->get(route('fa.store.cart'))->assertOk()->assertSee(route('fa.store.logout'));
        $this->get(route('fa.catalog'))->assertOk()->assertHeaderMissing('Set-Cookie')->assertDontSee(route('fa.store.logout'));
    }

    public function test_order_sign_in_returns_to_the_localized_order_history(): void
    {
        $customer = Customer::factory()->create();
        $this->withSession(['customer_otp' => [
            'phone' => $customer->phone,
            'hash' => Hash::make('123456'),
            'expires' => now()->addMinutes(5)->timestamp,
            'attempts' => 0,
        ]]);

        $this->get(route('en.store.login', ['next' => 'orders']))->assertOk()
            ->assertSeeText('Enter your verification code')
            ->assertSee('action="'.route('en.store.otp.verify').'"', escape: false)
            ->assertSee('name="next" value="orders"', escape: false)
            ->assertSee('autocomplete="one-time-code"', escape: false);

        $this->post(route('en.store.otp.verify'), ['next' => 'orders', 'code' => '123456'])
            ->assertRedirect(route('en.store.orders'));
        $this->assertAuthenticatedAs($customer, 'customer');
    }

    public function test_older_orders_remain_reachable_from_the_paginated_order_list(): void
    {
        $customer = Customer::factory()->create();
        $oldest = Order::factory()->for($customer)->create();
        Order::factory()->for($customer)->count(10)->create();
        $this->actingAs($customer, 'customer');

        $secondPage = route('fa.store.orders', ['page' => 2]);
        $this->get(route('fa.store.orders'))->assertOk()
            ->assertSee($secondPage)->assertDontSee(route('fa.store.order', $oldest));
        $this->get($secondPage)->assertOk()
            ->assertSee(route('fa.store.order', $oldest))->assertSee('صفحهٔ قبل');
    }

    public function test_support_lists_only_the_customers_order_conversations_with_messages(): void
    {
        $customer = Customer::factory()->create();
        $withMessages = Order::factory()->for($customer)->create();
        $withoutMessages = Order::factory()->for($customer)->create();
        $otherOrder = Order::factory()->create();
        foreach ([$withMessages, $otherOrder] as $order) {
            $order->conversation->messages()->create(['body' => 'Order question', 'from_staff' => false]);
        }

        $this->actingAs($customer, 'customer')->get(route('en.store.support'))->assertOk()
            ->assertSee(route('en.store.order', $withMessages).'#support')
            ->assertDontSee(route('en.store.order', $withoutMessages))
            ->assertDontSee(route('en.store.order', $otherOrder));
    }

    public function test_changed_prices_require_a_new_review_and_unpaid_cancellation_restores_stock(): void
    {
        $collection = $this->collection();
        $this->actingAs(Customer::factory()->create(), 'customer');
        $this->post(route('fa.store.cart.add', ['collection' => $collection->id, 'next' => 'checkout']))->assertRedirect(route('fa.store.checkout'));
        $this->post(route('fa.store.review'), ['address' => $this->address()])->assertRedirect();
        $token = session('checkout.review.token');
        $collection->update(['price_toman' => 200_000]);

        $this->from(route('fa.store.checkout'))->post(route('fa.store.place'), compact('token'))->assertSessionHasErrors('checkout');
        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(3, $collection->fresh()->stock);

        $this->post(route('fa.store.review'), ['address' => $this->address()])->assertRedirect();
        $this->post(route('fa.store.place'), ['token' => session('checkout.review.token')])->assertRedirect();
        $order = Order::query()->sole();
        $this->assertSame(2, $collection->fresh()->stock);
        $this->post(route('fa.store.cancel', $order))->assertRedirect(route('fa.store.order', $order));
        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame(3, $collection->fresh()->stock);
    }

    public function test_customization_and_receipt_review_can_be_managed_in_the_staff_panel(): void
    {
        $collection = $this->collection();
        $customer = Customer::factory()->create();
        $this->actingAs($customer, 'customer');
        $this->post(route('en.store.cart.add', ['collection' => $collection->id, 'next' => 'checkout']))->assertRedirect(route('en.store.checkout'));
        $this->post(route('en.store.review'), ['address' => $this->address(), 'customization' => 'Two ink colors'])->assertRedirect();
        $this->post(route('en.store.place'), ['token' => session('checkout.review.token')])->assertRedirect();
        $order = Order::query()->sole();
        $this->assertSame(OrderStatus::CustomizationReview, $order->status);
        $this->get(route('en.store.order', $order))->assertSee('Two ink colors')->assertDontSee('Studio Fixture');
        $this->actingAs(User::factory()->create(['is_staff' => true]), 'web');
        Filament::setCurrentPanel(Filament::getPanel('studio'));

        Livewire::test(ViewOrder::class, ['record' => $order->getRouteKey()])
            ->assertSee('Two ink colors')->callAction('advance', [
                'status' => 'awaiting_receipt', 'note' => 'Approved with an extra ink charge.', 'customization_toman' => 20_000,
            ])->assertHasNoActionErrors();
        $this->assertSame(OrderStatus::AwaitingReceipt, $order->refresh()->status);
        $this->assertSame(150_000, $order->total_toman);
        $this->get(route('en.store.order', $order))->assertSee('Studio Fixture')->assertSee('150,000');
        $this->post(route('en.store.receipt', $order), ['receipt_text' => 'Transfer 415234'])->assertRedirect();

        Livewire::test(ViewOrder::class, ['record' => $order->getRouteKey()])->assertSee('Transfer 415234')
            ->callAction('advance', ['status' => 'receipt_rejected', 'note' => 'Reference does not match.'])
            ->assertHasNoActionErrors();
        $this->assertSame(OrderStatus::ReceiptRejected, $order->fresh()->status);
        $this->post(route('en.store.receipt', $order), ['receipt_text' => 'Corrected transfer 555'])->assertRedirect();

        $orders = app(StoreOrderService::class);
        $staff = auth('web')->user();
        $orders->advance($order->fresh(), OrderStatus::Approved, $staff);
        $orders->advance($order->fresh(), OrderStatus::Preparing, $staff);
        $orders->advance($order->fresh(), OrderStatus::Shipped, $staff, tracking: 'POST123456');
        $orders->advance($order->fresh(), OrderStatus::Delivered, $staff);
        $this->get(route('en.store.order', $order))->assertSee('POST123456')->assertSee('Delivered');
        $this->assertSame(9, $order->events()->count());
        $this->assertDatabaseCount('store_sms', 18);
    }

    public function test_stale_collection_edits_preserve_inventory_reserved_after_opening_the_form(): void
    {
        $collection = $this->collection();
        $this->actingAs(User::factory()->create(['is_staff' => true]), 'web');
        Filament::setCurrentPanel(Filament::getPanel('studio'));

        $editor = Livewire::test(EditCollection::class, ['record' => $collection->id]);
        $collection->decrement('stock');
        $editor->fillForm(['description_en' => 'Updated copy'])->call('save')->assertHasNoFormErrors();
        $this->assertSame(2, $collection->fresh()->stock);
        $this->assertSame('Updated copy', $collection->fresh()->description_en);

        $collection->decrement('stock');
        $editor->fillForm(['stock' => 6])->call('save')->assertHasFormErrors(['stock']);
        $this->assertSame(1, $collection->fresh()->stock);
    }

    public function test_staff_cannot_approve_a_replaced_receipt_from_an_old_order_view(): void
    {
        $order = Order::factory()->create();
        $orders = app(StoreOrderService::class);
        $orders->submitReceipt($order, 'Original transfer', null);
        $staff = User::factory()->create(['is_staff' => true]);
        $this->actingAs($staff, 'web');
        Filament::setCurrentPanel(Filament::getPanel('studio'));

        $oldView = Livewire::test(ViewOrder::class, ['record' => $order->number])->assertSee('Original transfer');
        $orders->advance($order->fresh(), OrderStatus::ReceiptRejected, $staff, 'Incorrect reference');
        $orders->submitReceipt($order->fresh(), 'Replacement transfer', null);
        $oldView->callAction('advance', ['status' => OrderStatus::Approved->value]);

        $this->assertSame(OrderStatus::UnderReview, $order->fresh()->status);
        $this->assertSame('Replacement transfer', $order->fresh()->payment->receipt_text);
    }

    public function test_general_and_order_support_messages_are_private_and_replies_notify_the_customer(): void
    {
        $customer = Customer::factory()->create();
        $order = Order::factory()->for($customer)->create();
        $this->actingAs($customer, 'customer');
        $this->post(route('fa.store.support.message'), ['body' => 'سفارش سفارشی می‌خواهم'])->assertRedirect();
        $this->post(route('fa.store.order.message', $order), ['body' => 'سؤال دربارهٔ ارسال'])->assertRedirect();
        $general = $customer->supportConversations()->whereNull('order_id')->sole();
        $this->assertTrue($general->needs_reply);
        $this->assertTrue($order->conversation->needs_reply);
        $this->get(route('fa.store.support'))->assertSee('سفارش سفارشی می‌خواهم')
            ->assertSee(route('fa.store.order', $order).'#support')
            ->assertDontSee('سؤال دربارهٔ ارسال');
        $this->get(route('fa.store.order', $order))->assertSee('سؤال دربارهٔ ارسال');

        $this->actingAs(User::factory()->create(['is_staff' => true]), 'web');
        Filament::setCurrentPanel(Filament::getPanel('studio'));

        Livewire::test(ViewSupportConversation::class, ['record' => $general->getRouteKey()])
            ->assertSee('سفارش سفارشی می‌خواهم')
            ->callAction('reply', ['body' => 'لطفاً طرح دلخواه را توضیح دهید.'])->assertHasNoActionErrors();
        $this->assertFalse($general->fresh()->needs_reply);
        $this->get(route('fa.store.support'))->assertSee('لطفاً طرح دلخواه را توضیح دهید.');
        $this->assertDatabaseCount('store_sms', 3);
    }

    public function test_customers_and_staff_can_exchange_private_support_files(): void
    {
        $customer = Customer::factory()->create();
        $order = Order::factory()->for($customer)->create();
        $this->actingAs($customer, 'customer');

        $this->post(route('en.store.support.message'), [
            'attachments' => [
                UploadedFile::fake()->image('artwork.png'),
                UploadedFile::fake()->createWithContent('details.txt', 'Print sizing questions'),
            ],
        ])->assertRedirect(route('en.store.support'));
        $general = $customer->supportConversations()->whereNull('order_id')->sole();
        $firstMessage = $general->messages()->sole();
        $this->assertSame('', $firstMessage->body);
        $this->assertSame(['artwork.png', 'details.txt'], $firstMessage->attachments->pluck('name')->all());

        $file = $firstMessage->attachments->first();
        Storage::disk('local')->assertExists($file->path);
        $customerDownload = route('en.store.support.attachment', $file);
        $staffDownload = route('studio.support.attachment', $file);
        $this->get(route('en.store.support'))->assertSee($customerDownload)->assertSee('details.txt');
        $this->get($customerDownload)->assertDownload('artwork.png')
            ->assertHeader('Content-Type', 'application/octet-stream')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get($staffDownload)->assertRedirect(route('filament.studio.auth.login'));

        $this->post(route('en.store.order.message', $order), [
            'body' => 'For this order',
            'attachments' => [UploadedFile::fake()->image('order-art.png')],
        ])->assertRedirect(route('en.store.order', $order).'#support');
        $this->get(route('en.store.order', $order))->assertSee('order-art.png')->assertDontSee('details.txt');

        $this->actingAs(Customer::factory()->create(), 'customer');
        $this->get($customerDownload)->assertNotFound();
        $this->actingAs(User::factory()->create(), 'web');
        $this->get($staffDownload)->assertForbidden();

        $this->actingAs(User::factory()->create(['is_staff' => true]), 'web');
        Filament::setCurrentPanel(Filament::getPanel('studio'));

        $this->get($staffDownload)->assertDownload('artwork.png');
        Livewire::test(ViewSupportConversation::class, ['record' => $order->conversation->id])
            ->assertSee('order-art.png')
            ->callAction('reply', ['attachments' => [UploadedFile::fake()->image('proof.jpg')]])
            ->assertHasNoActionErrors();

        $proof = SupportAttachment::query()->latest('id')->firstOrFail();
        $this->assertSame('proof.jpg', $proof->name);
        $this->assertTrue($proof->message->from_staff);
        $this->actingAs($customer, 'customer');
        $this->get(route('en.store.order', $order))->assertSee('proof.jpg');
        $this->get(route('fa.store.support.attachment', $proof))->assertDownload('proof.jpg');
    }

    public function test_support_rejects_empty_messages_and_unsupported_or_excess_attachments(): void
    {
        $this->actingAs(Customer::factory()->create(), 'customer');
        $compose = route('en.store.support');
        $send = route('en.store.support.message');

        $this->from($compose)->post($send)->assertSessionHasErrors('body');
        $this->from($compose)->post($send, [
            'attachments' => [UploadedFile::fake()->createWithContent('art.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>')],
        ])->assertSessionHasErrors('attachments.0');
        $this->from($compose)->post($send, [
            'attachments' => array_map(fn (int $number) => UploadedFile::fake()->image("image-{$number}.png"), range(1, 4)),
        ])->assertSessionHasErrors('attachments');

        $this->assertDatabaseCount('support_conversations', 0);
        $this->assertDatabaseCount('order_messages', 0);
        Storage::disk('local')->assertDirectoryEmpty('support-attachments');
    }

    public function test_staff_manage_sms_recipients_and_policies_independently_of_practice_checkout(): void
    {
        $settings = ['demo' => true, 'card_number' => '0000000000000000', 'cardholder' => 'Zagh Demo'];
        Setting::write(StoreSettings::KEY, $settings);

        $this->actingAs(User::factory()->create(['is_staff' => true]), 'web');
        Filament::setCurrentPanel(Filament::getPanel('studio'));
        $panel = Livewire::test(SettingsPage::class);
        $panel->fillForm(['recipients' => [['phone' => '۰۹۱۲۹۸۷۶۵۴۳'], ['phone' => self::ADMIN_PHONE], ['phone' => '09121234567']]], 'smsForm')
            ->call('saveSms')->assertHasNoFormErrors([], 'smsForm');

        $this->assertSame([self::ADMIN_PHONE, self::CUSTOMER_PHONE], StoreSettings::adminSmsRecipients());
        $this->assertSame($settings, Setting::read(StoreSettings::KEY));

        $panel->fillForm(['recipients' => [['phone' => 'not-a-phone']]], 'smsForm')
            ->call('saveSms')->assertHasFormErrors(['recipients.0.phone'], 'smsForm');
        $this->assertSame([self::ADMIN_PHONE, self::CUSTOMER_PHONE], StoreSettings::adminSmsRecipients());

        $panel->fillForm(['recipients' => []], 'smsForm')->call('saveSms')->assertHasNoFormErrors([], 'smsForm');
        $this->assertSame([], StoreSettings::adminSmsRecipients());

        $policies = [
            'delivery_en' => 'Allow two working days for dispatch.',
            'returns_en' => 'Message the studio before posting an item back.',
            'delivery_fa' => 'آماده‌سازی تا دو روز کاری زمان می‌برد.',
            'returns_fa' => 'پیش از پس‌فرستادن کالا، به استودیو پیام بدهید.',
        ];
        $panel->fillForm($policies, 'policyForm')->call('savePolicies')->assertHasNoFormErrors([], 'policyForm');
        $this->assertEquals($policies, Setting::read(StoreSettings::SHOPPING_POLICIES_KEY));
        $this->assertSame($settings, Setting::read(StoreSettings::KEY));
        $this->assertSame([], StoreSettings::adminSmsRecipients());
    }

    public function test_shopping_help_shows_localized_policies_without_starting_a_session(): void
    {
        Setting::write(StoreSettings::SHOPPING_POLICIES_KEY, [
            'delivery_en' => 'Allow two working days for dispatch.',
            'returns_en' => 'Message the studio before posting an item back.',
            'delivery_fa' => 'آماده‌سازی تا دو روز کاری زمان می‌برد.',
            'returns_fa' => 'پیش از پس‌فرستادن کالا، به استودیو پیام بدهید.',
        ]);

        $this->get(route('en.shopping-help'))->assertOk()->assertHeaderMissing('Set-Cookie')
            ->assertSee('Allow two working days for dispatch.')
            ->assertSee('Message the studio before posting an item back.')
            ->assertSee('Standard shipping is 30,000 toman per order.')
            ->assertSee('within 48 hours.')
            ->assertSee(route('en.store.support'))
            ->assertSee(route('fa.shopping-help'))
            ->assertDontSee('آماده‌سازی تا دو روز کاری زمان می‌برد.');

        $this->get(route('fa.shopping-help'))->assertOk()->assertHeaderMissing('Set-Cookie')
            ->assertSee('lang="fa" dir="rtl"', escape: false)
            ->assertSee('آماده‌سازی تا دو روز کاری زمان می‌برد.')
            ->assertSee('پیش از پس‌فرستادن کالا، به استودیو پیام بدهید.')
            ->assertSee(route('en.shopping-help'))
            ->assertDontSee('Message the studio before posting an item back.');
    }

    public function test_store_settings_normalize_the_card_and_sms_submissions_are_not_repeated(): void
    {
        $staff = User::factory()->create(['is_staff' => true]);
        $this->actingAs($staff, 'web');
        Filament::setCurrentPanel(Filament::getPanel('studio'));
        Livewire::test(SettingsPage::class)->fillForm([
            'card_number' => '۱۲۳۴-۵۶۷۸-۹۰۱۲-۳۴۵۶', 'cardholder' => 'Zagh', 'shipping_toman' => 40000,
        ])->call('save')->assertHasNoFormErrors();
        $this->assertSame('1234567890123456', StoreSettings::checkout()['card_number']);
        $this->assertSame(40000, StoreSettings::checkout()['shipping_toman']);

        $order = Order::factory()->create(['payment_expires_at' => now()->subMinute()]);
        app(StoreOrderService::class)->expirePending();
        $this->assertSame(OrderStatus::Expired, $order->fresh()->status);

        Http::fakeSequence('sms.test/api/v1/sms/send')
            ->push(['data' => ['id' => 'order-event-fixture']], 202)
            ->pushFailedConnection();
        $this->artisan('zagh:store-sms')->assertSuccessful();
        $this->artisan('zagh:store-sms')->assertSuccessful();
        Http::assertSentCount(2);
        $this->assertSame(['accepted', 'uncertain'], StoreSms::query()->orderBy('id')->pluck('state')->all());
        $this->assertDatabaseHas('store_sms', ['gateway_id' => 'order-event-fixture']);
    }

    public function test_sms_health_reports_the_gateway_status_without_sending_a_message(): void
    {
        Http::fakeSequence('sms.test/api/v1/health')->pushStatus(401)->pushStatus(200);

        $this->artisan('zagh:sms-health')->expectsOutputToContain('HTTP 401')->assertFailed();
        $this->artisan('zagh:sms-health')->expectsOutputToContain('responded successfully')->assertSuccessful();

        Http::assertSentCount(2);
        Http::assertNotSent(fn (GatewayRequest $request): bool => $request->method() !== 'GET');
    }

    public function test_otp_is_limited_and_expires_without_creating_an_account(): void
    {
        Http::fake(['sms.test/api/v1/sms/send' => Http::response(['data' => ['id' => 'code-fixture']], 202)]);
        $this->post(route('fa.store.otp.send'), ['phone' => self::CUSTOMER_PHONE])->assertRedirect();
        $this->from(route('fa.store.login'))->post(route('fa.store.otp.send'), ['phone' => '09121234567'])->assertSessionHasErrors('phone');
        $this->travel(6)->minutes();
        $this->from(route('fa.store.login'))->post(route('fa.store.otp.verify'), ['code' => '123456'])->assertSessionHasErrors('code');
        Http::assertSentCount(1);
        $this->assertGuest('customer');
        $this->assertDatabaseCount('customers', 0);
    }

    private function collection(): Collection
    {
        return Collection::query()->create([
            'name_fa' => 'مجموعهٔ آزمایشی',
            'name_en' => 'Test collection',
            'slug_fa' => 'مجموعه-آزمایشی',
            'slug_en' => 'test-collection',
            'description_fa' => 'توضیحات',
            'description_en' => 'Sample collection',
            'price_toman' => 100_000,
            'stock' => 3,
            'published_at' => now(),
        ]);
    }

    private function address(): array
    {
        return [
            'recipient' => 'Recipient',
            'province' => 'Tehran',
            'city' => 'Tehran',
            'street' => 'Example 25',
            'postal_code' => '۱۲۳۴۵۶۷۸۹۰',
        ];
    }
}
