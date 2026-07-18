<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->string('merchant_order_id')->nullable()->unique()->after('payment_status');
            $table->string('payment_reference')->nullable()->after('merchant_order_id');
            $table->text('payment_url')->nullable()->after('payment_reference');
            $table->string('payment_channel_code')->nullable()->after('payment_url');
            $table->timestamp('paid_at')->nullable()->after('payment_channel_code');
            $table->json('gateway_payload')->nullable()->after('paid_at');
        });
    }

    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->dropColumn([
                'merchant_order_id',
                'payment_reference',
                'payment_url',
                'payment_channel_code',
                'paid_at',
                'gateway_payload',
            ]);
        });
    }
};
