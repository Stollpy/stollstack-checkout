<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('checkout_prices', function (Blueprint $table) {
            $table->id();
            $table->morphs('priceable');
            $table->string('currency', 3);
            $table->integer('amount');
            $table->string('provider_price_id')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->unique(['priceable_type', 'priceable_id', 'currency']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('checkout_prices');
    }
};
