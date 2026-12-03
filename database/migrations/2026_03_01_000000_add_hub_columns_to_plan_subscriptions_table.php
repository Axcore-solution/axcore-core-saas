<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plan_subscriptions', function (Blueprint $table) {
            $table->string('provider', 16)->nullable()->after('paypal_subscription_id'); // stripe|paypal (central billing hub)
            $table->string('currency', 3)->nullable()->after('provider');
            $table->boolean('cancel_at_period_end')->default(false)->after('currency');
            $table->timestamp('started_at')->nullable()->after('cancel_at_period_end');
        });
    }

    public function down(): void
    {
        Schema::table('plan_subscriptions', function (Blueprint $table) {
            $table->dropColumn(['provider', 'currency', 'cancel_at_period_end', 'started_at']);
        });
    }
};
