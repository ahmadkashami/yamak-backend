<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Laravel\Sanctum\PersonalAccessToken;

class AppPushInstallation extends Model
{
    use HasFactory;

    protected $fillable = [
        'app_user_id',
        'personal_access_token_id',
        'device_installation_id',
        'expo_push_token',
        'active_expo_push_token',
        'platform',
        'app_package',
        'permission_state',
        'is_active',
        'last_registered_at',
        'last_seen_at',
        'revoked_at',
        'last_error_code',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'last_registered_at' => 'datetime',
        'last_seen_at' => 'datetime',
        'revoked_at' => 'datetime',
    ];

    public function appUser(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(AppUser::class);
    }

    public function personalAccessToken(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(PersonalAccessToken::class, 'personal_access_token_id');
    }

    /**
     * Future push delivery must use this scope to exclude revoked/inactive rows,
     * missing owner/token bindings, and deleted or expired Sanctum sessions.
     */
    public function scopeDeliverable($query)
    {
        return $query
            ->where('is_active', true)
            ->whereNotNull('active_expo_push_token')
            ->whereNotNull('app_user_id')
            ->whereNotNull('personal_access_token_id')
            ->whereNull('revoked_at')
            ->whereHas('appUser', function ($q) {
                $q->where('status', 'active');
            })
            ->whereHas('personalAccessToken', function ($q) {
                $q->where(function ($inner) {
                    $inner->whereNull('expires_at')
                        ->orWhere('expires_at', '>', now());
                });
            });
    }
}
