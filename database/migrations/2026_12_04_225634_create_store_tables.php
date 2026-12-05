<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('collections', function (Blueprint $table): void {
            $table->unsignedBigInteger('price_toman')->nullable();
            $table->unsignedInteger('stock')->nullable();
        });

        Schema::create('customers', function (Blueprint $table): void {
            $table->id();
            $table->string('phone', 16)->unique();
            $table->string('locale', 2)->default('fa');
            $table->string('name')->nullable();
            $table->text('address')->nullable();
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->string('number', 26)->unique();
            $table->uuid('checkout_token')->unique();
            $table->string('status')->index();
            $table->unsignedInteger('status_revision')->default(0);
            $table->string('locale', 2);
            $table->unsignedBigInteger('subtotal_toman');
            $table->unsignedBigInteger('shipping_toman');
            $table->unsignedBigInteger('customization_toman')->default(0);
            $table->unsignedBigInteger('total_toman');
            $table->text('shipping_address');
            $table->text('customization')->nullable();
            $table->string('tracking_code')->nullable();
            $table->timestamp('payment_expires_at')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('order_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('collection_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name_fa');
            $table->string('name_en');
            $table->unsignedBigInteger('unit_price_toman');
            $table->unsignedInteger('quantity');
            $table->boolean('stock_reserved');
        });

        Schema::create('order_payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('method');
            $table->text('instructions');
            $table->text('receipt_text')->nullable();
            $table->string('receipt_image')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();
        });

        Schema::create('order_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status');
            $table->text('note')->nullable();
            $table->timestamp('created_at');
        });

        Schema::create('support_conversations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('order_id')->nullable()->unique()->constrained()->cascadeOnDelete();
            $table->string('reference')->unique();
            $table->boolean('needs_reply')->default(false);
            $table->timestamps();
        });

        Schema::create('order_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('support_conversation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('from_staff');
            $table->text('body');
            $table->timestamps();
        });

        Schema::create('store_sms', function (Blueprint $table): void {
            $table->id();
            $table->string('event_key');
            $table->text('recipient');
            $table->text('body');
            $table->string('state')->index();
            $table->string('gateway_id')->nullable();
            $table->timestamps();
            $table->unique('event_key');
        });
    }

    public function down(): void
    {
        foreach (['store_sms', 'order_messages', 'support_conversations', 'order_events', 'order_payments', 'order_items', 'orders', 'customers'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::table('collections', fn (Blueprint $table) => $table->dropColumn(['price_toman', 'stock']));
    }
};
