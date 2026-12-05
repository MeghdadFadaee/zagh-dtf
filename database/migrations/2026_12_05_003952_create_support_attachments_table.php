<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('support_attachments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_message_id')->index()->constrained()->cascadeOnDelete();
            $table->text('name');
            $table->string('path')->unique();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_attachments');
    }
};
