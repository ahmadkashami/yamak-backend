<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_push_installations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('app_user_id')->nullable()->constrained('app_users')->nullOnDelete();
            $table->foreignId('personal_access_token_id')->nullable()->constrained('personal_access_tokens')->nullOnDelete();
            $table->string('device_installation_id', 128);
            $table->string('expo_push_token', 255)->nullable();
            // DB-level atomic uniqueness for active tokens: only active rows carry the token in this unique column.
            $table->string('active_expo_push_token', 255)->nullable();
            $table->string('platform', 32)->nullable();
            $table->string('app_package', 128)->nullable();
            $table->string('permission_state', 32)->nullable();
            $table->boolean('is_active')->default(false);
            $table->timestamp('last_registered_at')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->string('last_error_code', 64)->nullable();
            $table->timestamps();

            $table->unique('device_installation_id');
            $table->unique('active_expo_push_token');
            $table->index(['app_user_id', 'is_active']);
            $table->index(['personal_access_token_id', 'is_active']);
            $table->index('expo_push_token');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_push_installations');
    }
};
