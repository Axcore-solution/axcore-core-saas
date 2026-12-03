<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('online_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('provider', 20); // stripe|paypal
            $table->nullableMorphs('payable'); // appointment / invoice / membership in the product app
            $table->string('provider_ref')->nullable()->unique(); // Checkout session id or PayPal order id
            $table->string('capture_ref')->nullable()->index(); // PaymentIntent id or PayPal capture id
            $table->unsignedBigInteger('amount_cents');
            $table->string('currency', 3);
            $table->string('status', 24)->default('created'); // created|pending|succeeded|failed|cancelled|partially_refunded|refunded
            $table->unsignedBigInteger('refunded_cents')->default(0);
            $table->string('description')->nullable();
            $table->string('customer_email')->nullable();
            $table->string('customer_name')->nullable();
            $table->string('return_token', 40)->unique();
            $table->string('failure_reason')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->index(['organization_id', 'status']);
        });

        Schema::create('online_refunds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('online_payment_id')->constrained('online_payments')->cascadeOnDelete();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('amount_cents');
            $table->string('provider_ref')->nullable()->unique();
            $table->string('status', 20)->default('pending'); // pending|succeeded|failed
            $table->string('reason')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('online_refunds');
        Schema::dropIfExists('online_payments');
    }
};
