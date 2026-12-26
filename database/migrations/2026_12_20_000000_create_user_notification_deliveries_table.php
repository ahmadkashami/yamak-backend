<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * B7.6d: durable, per-installation send-attempt evidence.
     *
     * Kept separate from the canonical inbox and from read receipts. Ticket
     * acceptance, provider receipt and real device evidence are distinct
     * columns; only the first two can be observed by the backend.
     */
    public function up(): void
    {
        Schema::create('user_notification_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_notification_id')->constrained('user_notifications')->cascadeOnDelete();
            $table->foreignId('app_push_installation_id')->nullable()->constrained('app_push_installations')->nullOnDelete();
            $table->string('expo_push_token', 255)->nullable();
            $table->string('idempotency_key', 255);
            $table->string('provider', 32)->default('expo');
            $table->string('provider_status', 32);
            $table->string('provider_ticket_id', 255)->nullable();
            $table->string('provider_error_code', 64)->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->string('receipt_status', 64)->nullable();
            $table->timestamp('receipt_checked_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('opened_at')->nullable();
            $table->timestamps();

            // One send attempt per (notification, installation) pair.
            $table->unique('idempotency_key');
            $table->index('provider_ticket_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_notification_deliveries');
    }
};
