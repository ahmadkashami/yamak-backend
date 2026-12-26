<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Http\Controllers\Controller;
use App\Models\AppPushInstallation;
use App\Models\AppUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PushInstallationController extends Controller
{
    public function register(Request $request): \Illuminate\Http\JsonResponse
    {
        $user = $this->authenticatedMobileUser($request);
        $token = $user->currentAccessToken();
        abort_unless($token !== null, 403);

        $data = $request->validate([
            'deviceInstallationId' => ['required', 'string', 'min:8', 'max:128', 'regex:/\A[A-Za-z0-9._:-]+\z/'],
            'expoPushToken' => ['required', 'string', 'max:255', 'regex:/\A(ExponentPushToken|ExpoPushToken)\[[A-Za-z0-9_-]+\]\z/'],
            'platform' => ['nullable', 'string', 'in:android,ios'],
            'appPackage' => ['nullable', 'string', 'max:128'],
            'permissionState' => ['nullable', 'string', 'in:granted,denied,undetermined,provisional'],
        ]);

        $now = now('UTC');

        $result = DB::transaction(function () use ($user, $token, $data, $now) {
            // Lock current user row to serialize account-side push mutations.
            AppUser::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();

            $expoToken = $data['expoPushToken'];
            $deviceId = $data['deviceInstallationId'];

            // Atomic active-token uniqueness: deactivate any other active installation holding this token.
            $conflicts = AppPushInstallation::query()
                ->where('active_expo_push_token', $expoToken)
                ->where('device_installation_id', '!=', $deviceId)
                ->lockForUpdate()
                ->get();

            foreach ($conflicts as $conflict) {
                $conflict->forceFill([
                    'is_active' => false,
                    'active_expo_push_token' => null,
                    'personal_access_token_id' => null,
                    'revoked_at' => $conflict->revoked_at ?? $now,
                    'last_error_code' => $conflict->app_user_id === $user->id ? 'reassigned_device' : 'reassigned_owner',
                ])->save();
            }

            $installation = AppPushInstallation::query()
                ->where('device_installation_id', $deviceId)
                ->lockForUpdate()
                ->first();

            if (! $installation) {
                $installation = new AppPushInstallation([
                    'device_installation_id' => $deviceId,
                ]);
            }

            $installation->forceFill([
                'app_user_id' => $user->id,
                'personal_access_token_id' => $token->getKey(),
                'expo_push_token' => $expoToken,
                'active_expo_push_token' => $expoToken,
                'platform' => $data['platform'] ?? $installation->platform,
                'app_package' => $data['appPackage'] ?? $installation->app_package,
                'permission_state' => $data['permissionState'] ?? 'granted',
                'is_active' => true,
                'last_registered_at' => $now,
                'last_seen_at' => $now,
                'revoked_at' => null,
                'last_error_code' => null,
            ])->save();

            return $installation->fresh();
        });

        return response()->success($this->resource($result));
    }

    public function revoke(Request $request): \Illuminate\Http\JsonResponse
    {
        $user = $this->authenticatedMobileUser($request);

        $data = $request->validate([
            'deviceInstallationId' => ['required', 'string', 'min:8', 'max:128', 'regex:/\A[A-Za-z0-9._:-]+\z/'],
        ]);

        $now = now('UTC');

        $result = DB::transaction(function () use ($user, $data, $now) {
            AppUser::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();

            $installation = AppPushInstallation::query()
                ->where('device_installation_id', $data['deviceInstallationId'])
                ->lockForUpdate()
                ->first();

            // Idempotent/safe: unknown or non-owned installation is not revealed/modified.
            if (! $installation
                || (int) $installation->app_user_id !== (int) $user->id
                || (int) $installation->personal_access_token_id !== (int) $user->currentAccessToken()->getKey()) {
                return null;
            }

            if ($installation->is_active || $installation->active_expo_push_token !== null || $installation->revoked_at === null) {
                $installation->forceFill([
                    'is_active' => false,
                    'active_expo_push_token' => null,
                    'personal_access_token_id' => null,
                    'revoked_at' => $installation->revoked_at ?? $now,
                    'last_seen_at' => $now,
                    'last_error_code' => 'revoked_by_user',
                ])->save();
            }

            return $installation->fresh();
        });

        return response()->success($this->resource($result));
    }

    private function authenticatedMobileUser(Request $request): AppUser
    {
        $user = $request->user();
        if (! $user instanceof AppUser || ! $user->exists || $user->trashed() || $user->status !== 'active') {
            abort(403);
        }
        if (! $user->currentAccessToken() || ! $user->tokenCan('mobile')) {
            abort(403);
        }

        return $user;
    }

    private function resource(?AppPushInstallation $installation): array
    {
        if (! $installation) {
            return [
                'deviceInstallationId' => null,
                'isActive' => false,
                'revoked' => true,
            ];
        }

        return [
            'id' => $installation->id,
            'deviceInstallationId' => $installation->device_installation_id,
            'platform' => $installation->platform,
            'appPackage' => $installation->app_package,
            'permissionState' => $installation->permission_state,
            'isActive' => (bool) $installation->is_active,
            'lastRegisteredAt' => optional($installation->last_registered_at)->toJSON(),
            'lastSeenAt' => optional($installation->last_seen_at)->toJSON(),
            'revokedAt' => optional($installation->revoked_at)->toJSON(),
        ];
    }
}
