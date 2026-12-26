<?php

namespace App\Http\Controllers\Api\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\AppPushInstallation;
use App\Models\AppUser;
use App\Services\UserNotificationDeliveryService;
use Illuminate\Http\Request;
use RuntimeException;

class NotificationController extends Controller
{
    public function __construct(
        private readonly UserNotificationDeliveryService $delivery,
    ) {
    }

    public function sendToUser(Request $request): \Illuminate\Http\JsonResponse
    {
        $data = $request->validate([
            'userId' => ['required', 'integer', 'exists:app_users,id'],
            'notification.title' => ['required', 'string', 'max:255'],
            'notification.body' => ['required', 'string'],
            'notification.data' => ['nullable', 'array'],
        ]);

        $user = AppUser::query()->find($data['userId']);

        if (! $user) {
            return response()->error('user not found', 400);
        }

        if (! AppPushInstallation::query()->deliverable()->where('app_user_id', $user->id)->exists()) {
            return response()->error('no deliverable push installation found in this user', 400);
        }

        try {
            $result = $this->delivery->createAndDeliver($user->id, [
                'title' => $data['notification']['title'],
                'body' => $data['notification']['body'],
            ]);
        } catch (RuntimeException $exception) {
            return response()->error($exception->getMessage(), 500);
        }

        return response()->success([
            'notificationId' => $result['notification']->id,
        ]);
    }

    public function sendToTopic(Request $request): \Illuminate\Http\JsonResponse
    {
        $data = $request->validate([
            'topic' => ['required', 'string', 'in:yamak-all'],
            'message.title' => ['required', 'string', 'max:255'],
            'message.body' => ['required', 'string'],
            'message.data' => ['nullable', 'array'],
        ]);

        try {
            $result = $this->delivery->createAndDeliver(null, [
                'title' => $data['message']['title'],
                'body' => $data['message']['body'],
                'type' => 'all',
            ]);
        } catch (RuntimeException $exception) {
            return response()->error($exception->getMessage(), 500);
        }

        return response()->success([
            'notificationId' => $result['notification']->id,
        ]);
    }
}
