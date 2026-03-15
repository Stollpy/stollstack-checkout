<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('checkout_guest_customers', function (Blueprint $table) {
            $table->id();
            $table->string('email');
            $table->string('provider_customer_id')->nullable();
            $table->string('session_token')->unique();
            $table->json('metadata')->nullable();
            $table->timestamp('converted_at')->nullable();
            $table->nullableMorphs('user');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('checkout_guest_customers');
    }
};
