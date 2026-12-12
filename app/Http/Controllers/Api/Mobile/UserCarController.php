<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Http\Controllers\Controller;
use App\Models\AppUser;
use App\Models\UserCar;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class UserCarController extends Controller
{
    public function index(Request $request): \Illuminate\Http\JsonResponse
    {
        /** @var AppUser $user */
        $user = $request->user();

        return response()->success(
            UserCar::query()
                ->where('app_user_id', $user->id)
                ->latest('id')
                ->get()
                ->map(fn (UserCar $car) => $this->carResource($car))
                ->values()
        );
    }

    public function store(Request $request): \Illuminate\Http\JsonResponse
    {
        /** @var AppUser $user */
        $user = $request->user();

        $data = $request->validate([
            'make' => ['nullable', 'string', 'max:255'],
            'model' => ['nullable', 'string', 'max:255'],
            'year' => ['nullable', 'string', 'max:20'],
            'type' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'string', 'max:50'],
        ]);

        $car = UserCar::query()->create([
            'app_user_id' => $user->id,
            'make' => $data['make'] ?? null,
            'model' => $data['model'] ?? null,
            'year' => $data['year'] ?? null,
            'type' => $data['type'] ?? 'Car',
            'status' => $data['status'] ?? 'active',
        ]);

        return response()->success($this->carResource($car));
    }

    public function update(Request $request, string $userCar): \Illuminate\Http\JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof AppUser, 404);

        $car = $user->cars()->findOrFail($userCar);

        // Validate only the JSON request payload (client input). Transport/query
        // parameters and trusted internal request attributes (e.g. SetLocale
        // metadata stored in attributes) are not car fields and must not be
        // treated as client patch payload.
        $input = $request->json()->all();
        $input = is_array($input) ? $input : [];

        $unsupported = array_diff(array_keys($input), ['make', 'model', 'year']);

        if ($unsupported !== []) {
            $errors = [];
            foreach ($unsupported as $field) {
                $errors[$field] = ['This field cannot be updated.'];
            }
            throw ValidationException::withMessages($errors);
        }

        if ($input === []) {
            throw ValidationException::withMessages([
                'make' => ['At least one of make, model or year must be supplied.'],
            ]);
        }

        $data = validator($input, [
            'make' => ['sometimes', 'nullable', 'string', 'max:255'],
            'model' => ['sometimes', 'nullable', 'string', 'max:255'],
            'year' => ['sometimes', 'nullable', 'string', 'max:20'],
        ])->validate();

        $car->fill($data);
        if ($car->isDirty(['make', 'model', 'year'])) {
            $car->save();
        }

        return response()->success($this->carResource($car));
    }

    public function destroy(Request $request, string $userCar): \Illuminate\Http\JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof AppUser, 404);

        $car = $user->cars()->findOrFail($userCar);
        $car->delete();

        return response()->success($this->carResource($car));
    }

    private function carResource(UserCar $car): array
    {
        return [
            'id' => $car->id,
            '_id' => (string) $car->id,
            'make' => $car->make,
            'model' => $car->model,
            'userId' => (string) $car->app_user_id,
            'year' => $car->year,
            'type' => $car->type,
            'status' => $car->status,
            'createdAt' => optional($car->created_at)->toJSON(),
            'updatedAt' => optional($car->updated_at)->toJSON(),
        ];
    }
}
