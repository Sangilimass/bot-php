<?php
// File: migrations/2024_01_01_000000_create_products_table.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('asin')->index();
            $table->string('title');
            $table->string('image_url');
            $table->decimal('price_original', 10, 2);
            $table->decimal('price_discount', 10, 2);
            $table->string('currency', 3);
            $table->string('affiliate_link');
            $table->string('fingerprint')->unique();
            $table->string('apify_item_id')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->bigInteger('telegram_message_id')->nullable();
            $table->enum('status', ['queued', 'sent', 'failed'])->default('queued');
            $table->timestamps();
            
            $table->index(['asin', 'status']);
            $table->index('fingerprint');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};