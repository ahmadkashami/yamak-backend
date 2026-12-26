<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Http\Controllers\Controller;
use App\Http\Resources\Mobile\UserNotificationResource;
use App\Models\AppUser;
use App\Models\UserNotification;
use App\Models\UserNotificationRead;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Connection;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UserNotificationController extends Controller
{
    public function mine(Request $request): \Illuminate\Http\JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof AppUser && $user->exists && ! $user->trashed()
            && $user->status === 'active' && $user->tokenCan('mobile'), 403);

        // Read raw query values so global trimming cannot silently normalize invalid limits.
        parse_str((string) $request->server('QUERY_STRING', ''), $input);
        $unsupported = array_diff(array_keys($input), ['perPage', 'cursor', 'lang']);
        if ($unsupported !== []) {
            throw ValidationException::withMessages(['parameters' => ['Unsupported notification parameters.']]);
        }
        $this->validateNotificationBody($request, true);

        $data = validator($input, [
            'perPage' => ['sometimes', 'required', 'string', 'regex:/\A(?:[1-9]|[1-4][0-9]|50)\z/'],
            'cursor' => ['sometimes', 'required', 'string', 'max:4096'],
            'lang' => ['sometimes', 'required', 'string', 'in:ar,en'],
        ])->validate();
        $perPage = isset($data['perPage']) ? (int) $data['perPage'] : 20;
        $cursor = isset($data['cursor']) ? $this->decodeCursor($data['cursor'], (int) $user->id) : null;

        $connection = DB::connection($user->getConnectionName());
        if ($connection->getDriverName() !== 'mysql' || $connection->transactionLevel() !== 0) {
            throw new \RuntimeException('Notification listing requires an independent MySQL/MariaDB read transaction.');
        }

        // Applies only to the next transaction, without changing session/global defaults.
        $connection->statement('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
        $pdo = $connection->getPdo();

        $result = $connection->transaction(function () use ($connection, $pdo, $user, $request, $perPage, $cursor) {
            // Laravel can reconnect while beginning a transaction; fail if isolation was lost.
            if ($connection->getPdo() !== $pdo) {
                throw new \RuntimeException('Notification read connection changed before transaction start.');
            }

            $engines = $connection->table('information_schema.tables')->useWritePdo()
                ->where('TABLE_SCHEMA', $connection->getDatabaseName())
                ->whereIn('TABLE_NAME', ['user_notifications', 'user_notification_reads'])
                ->pluck('ENGINE', 'TABLE_NAME');
            foreach (['user_notifications', 'user_notification_reads'] as $table) {
                if (strtoupper((string) $engines->get($table)) !== 'INNODB') {
                    throw new \RuntimeException('Notification listing requires InnoDB notification tables.');
                }
            }

            $visible = $this->visibleNotifications($user, $connection->getName());
            $snapshotId = $cursor['snapshotId'] ?? (int) ((clone $visible)->max('user_notifications.id') ?? 0);
            $snapshot = (clone $visible)->where('user_notifications.id', '<=', $snapshotId);
            $totalCount = (clone $snapshot)->count('user_notifications.id');
            $page = clone $snapshot;

            if ($cursor !== null) {
                $page->where(function (Builder $query) use ($cursor) {
                    if ($cursor['createdAt'] === null) {
                        $query->whereNull('user_notifications.created_at')
                            ->where('user_notifications.id', '<', $cursor['id']);

                        return;
                    }

                    $query->whereNull('user_notifications.created_at')
                        ->orWhere('user_notifications.created_at', '<', $cursor['createdAt'])
                        ->orWhere(function (Builder $tie) use ($cursor) {
                            $tie->where('user_notifications.created_at', $cursor['createdAt'])
                                ->where('user_notifications.id', '<', $cursor['id']);
                        });
                });
            }

            $rows = $page->select([
                'user_notifications.id', 'user_notifications.title', 'user_notifications.body',
                'user_notifications.description', 'user_notifications.type', 'user_notifications.expired_at',
                'user_notifications.created_at', 'user_notifications.updated_at',
                'notification_reads.id as receipt_id', 'notification_reads.read_at as receipt_read_at',
            ])->withCasts(['receipt_read_at' => 'datetime'])
                ->orderByRaw('user_notifications.created_at IS NULL ASC')
                ->orderByDesc('user_notifications.created_at')
                ->orderByDesc('user_notifications.id')
                ->limit($perPage + 1)
                ->get()
                ->values();
            $hasMore = $rows->count() > $perPage;
            $rows = $rows->take($perPage)->values();
            $last = $rows->last();
            $nextCursor = $hasMore ? Crypt::encryptString(json_encode([
                'version' => 1,
                'userId' => (int) $user->id,
                'snapshotId' => $snapshotId,
                'createdAt' => $last->getRawOriginal('created_at'),
                'id' => (int) $last->id,
            ], JSON_THROW_ON_ERROR)) : null;

            return [
                'list' => $rows->map(fn (UserNotification $notification) =>
                    (new UserNotificationResource($notification))->resolve($request))->all(),
                'metaData' => [
                    'totalCount' => $totalCount,
                    'currentCount' => $rows->count(),
                    'itemsPerPage' => $perPage,
                    'hasMore' => $hasMore,
                    'nextCursor' => $nextCursor,
                    'snapshotId' => $snapshotId,
                ],
                'unreadCount' => (clone $visible)->whereNull('notification_reads.id')->count('user_notifications.id'),
            ];
        });

        return response()->success($result);
    }

    public function unreadCount(Request $request): \Illuminate\Http\JsonResponse
    {
        $user = $this->operationUser($request);
        $this->validateOperationParameters($request);

        $result = $this->operationTransaction($user, false, function (Connection $connection, AppUser $currentUser) {
            return ['unreadCount' => $this->currentUnreadCount($currentUser, $connection->getName())];
        });

        return response()->success($result);
    }

    public function markRead(Request $request, string $notification): \Illuminate\Http\JsonResponse
    {
        $user = $this->operationUser($request);
        $id = filter_var($notification, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        abort_if($id === false, 404);
        $this->validateOperationParameters($request);

        $result = $this->operationTransaction($user, true, function (Connection $connection, AppUser $currentUser) use ($id, $request) {
            abort_unless($this->lockVisibleParents($currentUser, $connection->getName(), [$id]), 404);
            $this->insertMissingReads($currentUser, $connection, [$id], now('UTC'));

            $notification = $this->visibleNotifications($currentUser, $connection->getName())
                ->where('user_notifications.id', $id)
                ->select([
                    'user_notifications.id', 'user_notifications.title', 'user_notifications.body',
                    'user_notifications.description', 'user_notifications.type', 'user_notifications.expired_at',
                    'user_notifications.created_at', 'user_notifications.updated_at',
                    'notification_reads.id as receipt_id', 'notification_reads.read_at as receipt_read_at',
                ])->withCasts(['receipt_read_at' => 'datetime'])->firstOrFail();

            return [
                'notification' => (new UserNotificationResource($notification))->resolve($request),
                'unreadCount' => $this->currentUnreadCount($currentUser, $connection->getName()),
            ];
        });

        return response()->success($result);
    }

    public function markAllRead(Request $request): \Illuminate\Http\JsonResponse
    {
        $user = $this->operationUser($request);
        $this->validateOperationParameters($request);

        $result = $this->operationTransaction($user, true, function (Connection $connection, AppUser $currentUser) {
            // Capture once after the user lock; later arrivals are never added to this set.
            $ids = $this->visibleNotifications($currentUser, $connection->getName())
                ->whereNull('notification_reads.id')
                ->orderBy('user_notifications.id')
                ->pluck('user_notifications.id')->all();

            if (! $this->lockVisibleParents($currentUser, $connection->getName(), $ids)) {
                throw new \RuntimeException('Notification visibility changed during mark-all; retry after refresh.');
            }

            $markedCount = $this->insertMissingReads($currentUser, $connection, $ids, now('UTC'));

            return [
                'markedCount' => $markedCount,
                'unreadCount' => $this->currentUnreadCount($currentUser, $connection->getName()),
            ];
        });

        return response()->success($result);
    }

    private function operationUser(Request $request): AppUser
    {
        $user = $request->user();
        abort_unless($user instanceof AppUser && $user->exists && ! $user->trashed()
            && $user->status === 'active' && $user->tokenCan('mobile'), 403);

        return $user;
    }

    private function validateOperationParameters(Request $request): void
    {
        parse_str((string) $request->server('QUERY_STRING', ''), $input);
        if (array_diff(array_keys($input), ['lang']) !== []) {
            throw ValidationException::withMessages(['parameters' => ['Unsupported notification parameters.']]);
        }
        validator($input, ['lang' => ['sometimes', 'required', 'string', 'in:ar,en']])->validate();

        $this->validateNotificationBody($request, ! $request->isMethod('PATCH'));
    }

    private function validateNotificationBody(Request $request, bool $allowEmptyJsonArray): void
    {
        $body = $request->getContent();
        if ($body === '') {
            return;
        }

        if (! $request->isJson()) {
            throw ValidationException::withMessages(['parameters' => ['Unsupported notification parameters.']]);
        }

        try {
            $decoded = json_decode($body, false, 8, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw ValidationException::withMessages(['parameters' => ['Unsupported notification parameters.']]);
        }

        if ($decoded instanceof \stdClass && get_object_vars($decoded) === []) {
            return;
        }

        if ($allowEmptyJsonArray && is_array($decoded) && $decoded === []) {
            return;
        }

        throw ValidationException::withMessages(['parameters' => ['Unsupported notification parameters.']]);
    }

    private function operationTransaction(AppUser $user, bool $mutating, \Closure $operation): array
    {
        $connection = DB::connection($user->getConnectionName());
        if ($connection->getDriverName() !== 'mysql' || $connection->transactionLevel() !== 0) {
            throw new \RuntimeException('Notification operations require an independent MySQL/MariaDB transaction.');
        }
        // Mutations capture once, then count a fresh view; locked parents/receipts stay stable.
        $connection->statement($mutating
            ? 'SET TRANSACTION ISOLATION LEVEL READ COMMITTED'
            : 'SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
        $pdo = $connection->getPdo();

        return $connection->transaction(function () use ($connection, $pdo, $user, $mutating, $operation) {
            if ($connection->getPdo() !== $pdo) {
                throw new \RuntimeException('Notification connection changed before transaction start.');
            }

            $tables = ['user_notifications', 'user_notification_reads'];
            if ($mutating) {
                $tables[] = 'app_users';
            }
            $engines = $connection->table('information_schema.tables')->useWritePdo()
                ->where('TABLE_SCHEMA', $connection->getDatabaseName())
                ->whereIn('TABLE_NAME', $tables)->pluck('ENGINE', 'TABLE_NAME');
            foreach ($tables as $table) {
                if (strtoupper((string) $engines->get($table)) !== 'INNODB') {
                    throw new \RuntimeException('Notification operations require InnoDB tables.');
                }
            }

            $currentUser = $user;
            if ($mutating) {
                $currentUser = AppUser::on($connection->getName())->useWritePdo()
                    ->whereKey($user->id)->lockForUpdate()->first();
                abort_unless($currentUser !== null && $currentUser->status === 'active', 403);
            }

            return $operation($connection, $currentUser);
        });
    }

    private function currentUnreadCount(AppUser $user, string $connection): int
    {
        return $this->visibleNotifications($user, $connection)
            ->whereNull('notification_reads.id')->count('user_notifications.id');
    }

    private function lockVisibleParents(AppUser $user, string $connection, array $ids): bool
    {
        // Lock all parents before touching any receipt, in stable ID order.
        foreach (array_chunk($ids, 500) as $chunk) {
            $parents = UserNotification::on($connection)->useWritePdo()
                ->whereIn('id', $chunk)
                ->where(function (Builder $query) use ($user) {
                    $query->where('type', 'all')->orWhere('app_user_id', $user->id);
                })->orderBy('id')->sharedLock()->pluck('id');
            if ($parents->count() !== count($chunk)) {
                return false;
            }
        }

        return true;
    }

    private function insertMissingReads(AppUser $user, Connection $connection, array $ids, \DateTimeInterface $readAt): int
    {
        $inserted = 0;
        foreach (array_chunk($ids, 500) as $chunk) {
            $existing = UserNotificationRead::on($connection->getName())->useWritePdo()
                ->where('app_user_id', $user->id)->whereIn('user_notification_id', $chunk)
                ->orderBy('user_notification_id')->lockForUpdate()
                ->pluck('user_notification_id')->all();
            $missing = array_values(array_diff($chunk, $existing));
            if ($missing === []) {
                continue;
            }

            $written = $connection->table('user_notification_reads')->insert(array_map(fn ($id) => [
                'app_user_id' => $user->id,
                'user_notification_id' => $id,
                'read_at' => $readAt,
            ], $missing));
            if (! $written) {
                throw new \RuntimeException('Notification read receipts could not be stored.');
            }
            $inserted += count($missing);
        }

        return $inserted;
    }

    private function visibleNotifications(AppUser $user, string $connection): Builder
    {
        return UserNotification::on($connection)->useWritePdo()
            ->leftJoin('user_notification_reads as notification_reads', function ($join) use ($user) {
                $join->on('notification_reads.user_notification_id', '=', 'user_notifications.id')
                    ->where('notification_reads.app_user_id', '=', $user->id);
            })
            ->where(function (Builder $query) use ($user) {
                $query->where('user_notifications.type', 'all')
                    ->orWhere('user_notifications.app_user_id', $user->id);
            });
    }

    private function decodeCursor(string $cursor, int $userId): array
    {
        try {
            $data = json_decode(Crypt::decryptString($cursor), true, 8, JSON_THROW_ON_ERROR);
        } catch (DecryptException | \JsonException $exception) {
            throw ValidationException::withMessages(['cursor' => ['Invalid notification cursor.']]);
        }

        if (! is_array($data) || count($data) !== 5
            || ($data['version'] ?? null) !== 1 || ($data['userId'] ?? null) !== $userId
            || ! is_int($data['snapshotId'] ?? null) || $data['snapshotId'] < 1
            || ! is_int($data['id'] ?? null) || $data['id'] < 1 || $data['id'] > $data['snapshotId']
            || ! array_key_exists('createdAt', $data)) {
            throw ValidationException::withMessages(['cursor' => ['Invalid notification cursor.']]);
        }

        if ($data['createdAt'] !== null) {
            if (! is_string($data['createdAt'])
                || ! preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2} [0-9]{2}:[0-9]{2}:[0-9]{2}\z/', $data['createdAt'])) {
                throw ValidationException::withMessages(['cursor' => ['Invalid notification cursor.']]);
            }

            $timestamp = \DateTimeImmutable::createFromFormat(
                '!Y-m-d H:i:s', $data['createdAt'], new \DateTimeZone('UTC')
            );
            if ($timestamp === false || $timestamp->format('Y-m-d H:i:s') !== $data['createdAt']) {
                throw ValidationException::withMessages(['cursor' => ['Invalid notification cursor.']]);
            }
        }

        return $data;
    }
}
