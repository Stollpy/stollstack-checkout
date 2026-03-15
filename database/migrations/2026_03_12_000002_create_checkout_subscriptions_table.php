<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('checkout_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->json('metadata')->nullable();
            $table->string('provider_product_id')->nullable();
            $table->integer('sort_order')->default(0);
            $table->string('billing_interval')->default('month');
            $table->integer('interval_count')->default(1);
            $table->integer('trial_days')->nullable();
            $table->integer('grace_days')->nullable();
            $table->json('features_list')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('checkout_subscriptions');
    }
};
