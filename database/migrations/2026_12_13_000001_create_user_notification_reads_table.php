<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_notification_reads', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_notification_id');
            $table->unsignedBigInteger('app_user_id');
            $table->timestamp('read_at')->nullable();

            $table->unique(['app_user_id', 'user_notification_id']);
            $table->index('user_notification_id');
            $table->foreign('user_notification_id')->references('id')->on('user_notifications')->cascadeOnDelete();
            $table->foreign('app_user_id')->references('id')->on('app_users')->cascadeOnDelete();
        });

        DB::transaction(function () {
            // Query Builder includes soft-deleted parents; historical read time is unknown.
            $personalReads = DB::table('user_notifications as notifications')
                ->join('app_users as users', 'users.id', '=', 'notifications.app_user_id')
                ->leftJoin('user_notification_reads as reads', function ($join) {
                    $join->on('reads.user_notification_id', '=', 'notifications.id')
                        ->on('reads.app_user_id', '=', 'notifications.app_user_id');
                })
                ->where('notifications.is_read', true)
                ->where(function ($query) {
                    $query->whereNull('notifications.type')
                        ->orWhere('notifications.type', '!=', 'all');
                })
                ->whereNull('reads.id')
                ->select('notifications.id', 'notifications.app_user_id')
                ->selectRaw('NULL');

            DB::table('user_notification_reads')->insertUsing(
                ['user_notification_id', 'app_user_id', 'read_at'],
                $personalReads
            );
        });
    }

    public function down(): void
    {
        throw new RuntimeException('This migration is forward-only. A separately reviewed data-preserving migration is required to remove notification read history.');
    }
};
