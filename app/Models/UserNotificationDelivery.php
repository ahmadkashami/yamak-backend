<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserNotificationDelivery extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_notification_id',
        'app_push_installation_id',
        'expo_push_token',
        'idempotency_key',
        'provider',
        'provider_status',
        'provider_ticket_id',
        'provider_error_code',
        'accepted_at',
        'receipt_status',
        'receipt_checked_at',
        'delivered_at',
        'opened_at',
    ];

    protected $casts = [
        'accepted_at' => 'datetime',
        'receipt_checked_at' => 'datetime',
        'delivered_at' => 'datetime',
        'opened_at' => 'datetime',
    ];

    public function notification(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(UserNotification::class, 'user_notification_id');
    }

    public function installation(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(AppPushInstallation::class, 'app_push_installation_id');
    }
}
