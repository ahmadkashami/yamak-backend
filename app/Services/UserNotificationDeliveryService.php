<?php

namespace App\Services;

use App\Models\AppPushInstallation;
use App\Models\UserNotification;
use App\Models\UserNotificationDelivery;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * B7.6d send path: canonical inbox first, Expo transport second.
 *
 * The dashboard controller and legacy FCM path are intentionally untouched.
 * This service records each attempt once and never treats a provider ticket as
 * proof that the device received or opened the notification.
 */
final class UserNotificationDeliveryService
{
    private const INVALID_TOKEN_ERRORS = [
        'DeviceNotRegistered',
        'InvalidCredentials',
        'InvalidToken',
    ];

    public function __construct(private readonly ExpoNotificationService $expo)
    {
    }

    public function createAndDeliver(?int $appUserId, array $attributes): array
    {
        // Business truth is durable before any provider call. A transport
        // failure cannot roll back the canonical inbox record. A null owner
        // with type='all' is a single broadcast parent visible to every user.
        $notification = UserNotification::query()->create([
            'app_user_id' => $appUserId,
            'title' => $attributes['title'] ?? null,
            'body' => $attributes['body'] ?? null,
            'description' => $attributes['description'] ?? null,
            'type' => $attributes['type'] ?? null,
            'expired_at' => $attributes['expired_at'] ?? null,
        ]);

        return [
            'notification' => $notification,
            'deliveries' => $this->deliver($notification),
        ];
    }

    public function deliver(UserNotification $notification): array
    {
        $query = AppPushInstallation::query()
            ->deliverable()
            ->orderBy('id');

        // Broadcasts reach all deliverable installations; personal
        // notifications stay scoped to their owner.
        if ($notification->type !== 'all') {
            $query->where('app_user_id', $notification->app_user_id);
        }

        return $query->get()
            ->map(fn (AppPushInstallation $installation) => $this->deliverToInstallation($notification, $installation))
            ->all();
    }

    public function recordReceipt(
        string $providerTicketId,
        string $receiptStatus,
        ?string $errorCode = null
    ): ?UserNotificationDelivery {
        $delivery = UserNotificationDelivery::query()
            ->where('provider_ticket_id', $providerTicketId)
            ->first();

        if (! $delivery) {
            return null;
        }

        $isDelivered = $receiptStatus === 'delivered';
        $now = now('UTC');

        $delivery->forceFill([
            'receipt_status' => $receiptStatus,
            'receipt_checked_at' => $now,
            'delivered_at' => $isDelivered ? ($delivery->delivered_at ?? $now) : null,
        ])->save();

        if (! $isDelivered && $errorCode && in_array($errorCode, self::INVALID_TOKEN_ERRORS, true)) {
            $this->deactivateInvalidToken($delivery, $errorCode, $now);
        }

        return $delivery->fresh();
    }

    private function deliverToInstallation(
        UserNotification $notification,
        AppPushInstallation $installation
    ): UserNotificationDelivery {
        $idempotencyKey = hash('sha256', implode(':', [
            'user-notification',
            $notification->id,
            $installation->id,
        ]));

        $existing = UserNotificationDelivery::query()
            ->where('idempotency_key', $idempotencyKey)
            ->first();

        if ($existing) {
            return $existing;
        }

        $token = (string) $installation->active_expo_push_token;
        $now = now('UTC');

        try {
            // Claim the attempt before calling the provider so a retry cannot
            // send the same notification to the same installation twice.
            $delivery = UserNotificationDelivery::query()->create([
                'user_notification_id' => $notification->id,
                'app_push_installation_id' => $installation->id,
                'expo_push_token' => $token,
                'idempotency_key' => $idempotencyKey,
                'provider' => 'expo',
                'provider_status' => 'pending',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        } catch (UniqueConstraintViolationException) {
            return UserNotificationDelivery::query()->where('idempotency_key', $idempotencyKey)->firstOrFail();
        }

        $payload = [
            'title' => 'You have a new notification',
            'body' => 'Open Yamak to view your notification.',
            'data' => [
                'kind' => 'notification',
                'notificationId' => $notification->id,
                'targetType' => 'notifications',
                'sentAt' => $now->toJSON(),
            ],
        ];

        try {
            $response = $this->expo->sendToToken($token, $payload);
        } catch (Throwable) {
            $delivery->forceFill([
                'provider_status' => 'error',
                'provider_error_code' => 'transport_error',
                'receipt_status' => 'not_sent',
            ])->save();

            return $delivery->fresh();
        }

        $outcome = $this->normalizeProviderResponse($response);

        $delivery->forceFill([
            'provider_status' => $outcome['accepted'] ? 'accepted' : 'error',
            'provider_ticket_id' => $outcome['ticket_id'],
            'provider_error_code' => $outcome['error_code'],
            'accepted_at' => $outcome['accepted'] ? now('UTC') : null,
            'receipt_status' => $outcome['accepted'] ? 'pending' : 'not_sent',
        ])->save();

        if (! $outcome['accepted'] && $outcome['error_code'] && in_array($outcome['error_code'], self::INVALID_TOKEN_ERRORS, true)) {
            $this->deactivateInvalidToken($delivery, $outcome['error_code'], now('UTC'));
        }

        return $delivery->fresh();
    }

    private function normalizeProviderResponse(array $response): array
    {
        $data = $response['data'] ?? $response;

        if (isset($data[0]) && is_array($data[0])) {
            $data = $data[0];
        }

        if (! is_array($data)) {
            return ['accepted' => false, 'ticket_id' => null, 'error_code' => 'invalid_provider_response'];
        }

        $status = $data['status'] ?? null;
        $ticketId = isset($data['id']) && is_scalar($data['id']) ? (string) $data['id'] : null;
        $errorCode = $data['details']['error'] ?? null;

        if (! is_string($errorCode) || $errorCode === '') {
            $errorCode = $status === 'error' ? 'provider_error' : null;
        }

        return [
            'accepted' => $status === 'ok' && $ticketId !== null,
            'ticket_id' => $status === 'ok' ? $ticketId : null,
            'error_code' => $status === 'ok' ? null : $errorCode,
        ];
    }

    private function deactivateInvalidToken(
        UserNotificationDelivery $delivery,
        string $errorCode,
        \Illuminate\Support\Carbon $now
    ): void {
        $installationId = $delivery->app_push_installation_id;
        $token = $delivery->expo_push_token;

        if (! $installationId || ! $token || ! $delivery->created_at) {
            return;
        }

        // Only deactivate the exact registration used by this attempt, and
        // only if it has not been refreshed since the attempt was claimed.
        AppPushInstallation::query()
            ->whereKey($installationId)
            ->where('active_expo_push_token', $token)
            ->where(function ($query) use ($delivery) {
                $query->whereNull('last_registered_at')
                    ->orWhere('last_registered_at', '<=', $delivery->created_at);
            })
            ->update([
                'is_active' => false,
                'active_expo_push_token' => null,
                'personal_access_token_id' => null,
                'revoked_at' => $now,
                'last_error_code' => $errorCode,
                'updated_at' => $now,
            ]);
    }
}
