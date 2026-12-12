<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_cars', function (Blueprint $table) {
            $table->string('make', 255)->nullable()->default(null)
                ->charset('utf8mb4')->collation('utf8mb4_unicode_ci')->change();
            $table->string('model', 255)->nullable()->default(null)
                ->charset('utf8mb4')->collation('utf8mb4_unicode_ci')->change();
        });
    }

    public function down(): void
    {
        // Narrowing can truncate values accepted by the 255-character API contract.
        throw new RuntimeException('This migration is forward-only. A separately reviewed data-safe migration is required to narrow make/model to 191 characters.');
    }
};
