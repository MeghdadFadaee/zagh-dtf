<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Order;
use App\Support\CatalogImage;
use App\Support\PhoneNumber;
use App\Support\StoreOrderService;
use App\Support\SupportMessageAttachments;
use Filament\Facades\Filament;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        return view('studio.store.account', [
            'latestOrder' => $this->customer($request)->orders()->latest('id')->first(),
        ]);
    }

    public function orders(Request $request): View
    {
        return view('studio.store.orders', [
            'orders' => $this->customer($request)->orders()->latest('id')->paginate(10),
        ]);
    }

    public function editProfile(Request $request): View
    {
        return view('studio.store.profile', [
            'customer' => $this->customer($request),
        ]);
    }

    public function profile(Request $request): RedirectResponse
    {
        $customer = $this->customer($request);
        $hasAddress = collect($request->input('address', []))->contains(fn ($value): bool => filled($value));
        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:120'],
            ...($hasAddress && ! $request->boolean('clear_address') ? CheckoutController::addressRules() : []),
        ], attributes: Arr::dot(__('store.attributes')));
        $address = $data['address'] ?? null;
        if ($address) {
            $address['postal_code'] = PhoneNumber::dialString($address['postal_code']);
        }

        $customer->update(['name' => $data['name'] ?? null, 'address' => $address, 'locale' => app()->getLocale()]);

        return to_route(app()->getLocale().'.store.profile.edit')->with('store_status', __('store.saved'));
    }

    public function order(Request $request, Order $order): View
    {
        $this->authorizeOrder($request, $order);
        $order->load(['items', 'payment', 'events', 'conversation']);

        return view('studio.store.order', [
            'order' => $order,
            'messages' => $order->conversation->messages()->with('attachments')->latest('id')->simplePaginate(25, pageName: 'messages'),
        ]);
    }

    public function receipt(Request $request, Order $order, CatalogImage $images, StoreOrderService $orders): RedirectResponse
    {
        $this->authorizeOrder($request, $order);
        $data = $request->validate([
            'receipt_text' => ['nullable', 'required_without:receipt_image', 'string', 'max:1000'],
            'receipt_image' => ['nullable', 'required_without:receipt_text', 'image', 'mimetypes:image/jpeg,image/png,image/webp', 'max:8192', 'dimensions:max_width=4096,max_height=4096'],
        ], attributes: Arr::dot(__('store.attributes')));

        $image = $request->file('receipt_image');
        $path = $image ? $images->prepareFromPath($image->getPathname(), 'store-receipts', 'receipt_image')['path'] : null;
        $orders->submitReceipt($order, $data['receipt_text'] ?? null, $path);

        return to_route(app()->getLocale().'.store.order', $order)->with('store_status', __('store.receipt_saved'));
    }

    public function receiptImage(Request $request, Order $order): BinaryFileResponse
    {
        $this->authorizeOrder($request, $order);

        return $this->downloadReceipt($order);
    }

    public function staffReceipt(Request $request, Order $order): BinaryFileResponse
    {
        abort_unless($request->user('web')?->canAccessPanel(Filament::getPanel('studio')), 403);

        return $this->downloadReceipt($order);
    }

    public function cancel(Request $request, Order $order, StoreOrderService $orders): RedirectResponse
    {
        $this->authorizeOrder($request, $order);
        $orders->cancel($order);

        return to_route(app()->getLocale().'.store.order', $order);
    }

    public function support(Request $request): View
    {
        $customer = $this->customer($request);
        $conversation = $customer->supportConversations()->whereNull('order_id')->first();

        return view('studio.store.support', [
            'messages' => $conversation?->messages()->with('attachments')->latest('id')->simplePaginate(25, pageName: 'messages'),
            'orderConversations' => $customer->supportConversations()
                ->whereHas('order', fn (Builder $orders) => $orders->whereBelongsTo($customer))
                ->has('messages')
                ->with('order:id,number')
                ->withMax('messages as latest_message_id', 'id')
                ->orderByDesc('latest_message_id')
                ->limit(6)
                ->get(),
        ]);
    }

    public function message(Request $request, StoreOrderService $orders, ?Order $order = null): RedirectResponse
    {
        $customer = $this->customer($request);
        if ($order) {
            $this->authorizeOrder($request, $order);
        }

        $data = $request->validate([
            'body' => ['nullable', 'required_without:attachments', 'string', 'max:2000'],
            'attachments' => ['sometimes', 'array'],
        ], messages: ['body.required_without' => __('store.message_or_attachment')], attributes: [
            ...Arr::dot(__('store.attributes')), 'attachments' => __('store.attachments'),
        ]);
        $files = SupportMessageAttachments::validated($data['attachments'] ?? []);
        $conversation = $order ? $order->conversation()->firstOrFail() : $customer->supportConversations()->firstOrCreate(
            ['reference' => 'customer:'.$customer->id],
            ['order_id' => null],
        );

        $orders->message($conversation, $data['body'] ?? '', files: $files);

        return $order
            ? redirect(route(app()->getLocale().'.store.order', $order).'#support')->with('store_status', __('store.message_sent'))
            : to_route(app()->getLocale().'.store.support')->with('store_status', __('store.message_sent'));
    }

    private function customer(Request $request): Customer
    {
        return $request->user('customer');
    }

    private function authorizeOrder(Request $request, Order $order): void
    {
        abort_unless($order->customer_id === $this->customer($request)->id, 404);
    }

    private function downloadReceipt(Order $order): BinaryFileResponse
    {
        $path = $order->payment()->value('receipt_image');
        $storage = Storage::disk('local');
        abort_unless($path && str_starts_with($path, 'store-receipts/') && $storage->exists($path), 404);

        return response()->download($storage->path($path), 'zagh-receipt.webp', [
            'Content-Type' => 'image/webp',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }
}
