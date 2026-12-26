<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_integrations', function (Blueprint $table) {
            $table->id();
            $table->uuid('site_id');
            $table->string('provider', 32); // razorpay | stripe | paypal
            $table->string('mode', 12)->default('test'); // test | live
            $table->string('currency', 8)->default('INR');
            $table->text('public_key')->nullable();      // encrypted at rest
            $table->text('secret_key')->nullable();      // encrypted at rest
            $table->text('webhook_secret')->nullable();  // encrypted at rest
            $table->string('status', 24)->default('pending_keys'); // pending_keys | configured | disabled
            $table->timestamps();

            $table->unique(['site_id', 'provider']);
            $table->foreign('site_id')->references('id')->on('sites')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_integrations');
    }
};
