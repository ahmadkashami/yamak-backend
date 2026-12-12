<?php

namespace Tests\Feature;

use App\Models\AppUser;
use App\Models\User;
use App\Models\UserCar;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MobileUserCarUpdateTest extends TestCase
{
    use RefreshDatabase;

    protected function connectionsToTransact(): array
    {
        return [config('database.default')];
    }

    public function test_owner_can_update_all_editable_fields_with_existing_resource(): void
    {
        $owner = $this->makeUser('owner');
        $car = $this->makeCar($owner);
        $other = $this->makeCar($this->makeUser('other'));
        $before = $car->getRawOriginal();
        $otherBefore = $other->getRawOriginal();
        $this->assertNull($before['deleted_at']);
        Sanctum::actingAs($owner, ['mobile']);

        $this->patchJson($this->url($car), ['make' => 'Honda', 'model' => 'Civic', 'year' => '2025'])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('errors', null)
            ->assertJsonPath('data.id', $car->id)
            ->assertJsonPath('data._id', (string) $car->id)
            ->assertJsonPath('data.userId', (string) $owner->id)
            ->assertJsonPath('data.make', 'Honda')
            ->assertJsonPath('data.model', 'Civic')
            ->assertJsonPath('data.year', '2025')
            ->assertJsonStructure(['message', 'data' => ['type', 'status', 'createdAt', 'updatedAt']]);

        $after = $car->fresh()->getRawOriginal();
        foreach (['id', 'app_user_id', 'type', 'status', 'created_at', 'deleted_at'] as $field) {
            $this->assertSame($before[$field], $after[$field]);
        }
        $this->assertNotSame($before['updated_at'], $after['updated_at']);
        $this->assertSame($otherBefore, $other->fresh()->getRawOriginal());
        $this->assertDatabaseHas('user_cars', ['id' => $car->id, 'make' => 'Honda', 'model' => 'Civic', 'year' => '2025']);
        $this->assertDatabaseCount('user_cars', 2);
    }

    public function test_partial_updates_preserve_omitted_values_and_do_not_reset_defaults(): void
    {
        $owner = $this->makeUser('owner');
        $car = $this->makeCar($owner);
        Sanctum::actingAs($owner, ['mobile']);

        $this->patchJson($this->url($car), ['make' => 'Honda'])->assertOk();
        $this->patchJson($this->url($car), ['model' => 'Civic'])->assertOk();

        $this->assertDatabaseHas('user_cars', [
            'id' => $car->id, 'app_user_id' => $owner->id,
            'make' => 'Honda', 'model' => 'Civic', 'year' => '2024',
            'type' => 'Private', 'status' => 'inactive', 'deleted_at' => null,
        ]);
    }

    public function test_each_editable_field_accepts_explicit_null_without_changing_other_values(): void
    {
        $owner = $this->makeUser('owner');
        $car = $this->makeCar($owner);
        Sanctum::actingAs($owner, ['mobile']);

        foreach (['make', 'model', 'year'] as $field) {
            $before = $car->fresh()->getRawOriginal();
            $this->patchJson($this->url($car), [$field => null])
                ->assertOk()->assertJsonPath('data.'.$field, null);
            $after = $car->fresh()->getRawOriginal();
            $this->assertNull($after[$field]);
            unset($before[$field], $before['updated_at'], $after[$field], $after['updated_at']);
            $this->assertSame($before, $after);
        }
    }

    public function test_existing_trim_and_empty_string_to_null_middleware_is_preserved(): void
    {
        $owner = $this->makeUser('owner');
        $car = $this->makeCar($owner);
        Sanctum::actingAs($owner, ['mobile']);

        $this->patchJson($this->url($car), ['make' => '  Honda  ', 'model' => '   ', 'year' => ''])
            ->assertOk()->assertJsonPath('data.make', 'Honda')
            ->assertJsonPath('data.model', null)->assertJsonPath('data.year', null);
    }

    public function test_existing_string_length_boundaries_and_permissive_year_rule_are_preserved(): void
    {
        $owner = $this->makeUser('owner');
        $car = $this->makeCar($owner);
        Sanctum::actingAs($owner, ['mobile']);
        $values = ['make' => str_repeat('M', 255), 'model' => str_repeat('N', 255), 'year' => str_repeat('Y', 20)];

        $this->patchJson($this->url($car), $values)->assertOk();
        foreach ($values as $field => $value) {
            $this->assertSame($value, $car->fresh()->getAttribute($field));
        }
        foreach (['make' => 'A', 'model' => 'B', 'year' => 'not-a-calendar-year'] as $field => $value) {
            $this->patchJson($this->url($car), [$field => $value])
                ->assertOk()->assertJsonPath('data.'.$field, $value);
        }
    }

    public function test_invalid_types_and_overlength_values_return_422_without_any_write(): void
    {
        $owner = $this->makeUser('owner');
        $car = $this->makeCar($owner);
        Sanctum::actingAs($owner, ['mobile']);

        foreach (['make' => 255, 'model' => 255, 'year' => 20] as $field => $limit) {
            foreach ([str_repeat('X', $limit + 1), [], ['nested' => 'value'], 2024, false] as $invalid) {
                $before = $car->fresh()->getRawOriginal();
                $response = $this->patchJson($this->url($car), [$field => $invalid]);
                $response->assertUnprocessable()->assertJsonPath('success', false)
                    ->assertJsonPath('data', null)->assertJsonPath('errors.code', 'VALIDATION_ERROR');
                $this->assertContains($field, array_column($response->json('errors.details'), 'field'));
                $this->assertSame($before, $car->fresh()->getRawOriginal());
            }
        }
    }

    public function test_empty_payload_is_rejected_using_the_existing_validation_envelope(): void
    {
        $owner = $this->makeUser('owner');
        $car = $this->makeCar($owner);
        $before = $car->getRawOriginal();
        Sanctum::actingAs($owner, ['mobile']);

        $this->patchJson($this->url($car), [])->assertUnprocessable()
            ->assertJsonPath('success', false)->assertJsonPath('data', null)
            ->assertJsonPath('errors.code', 'VALIDATION_ERROR')
            ->assertJsonStructure(['errors' => ['details' => [['field', 'message']]]]);
        $this->assertSame($before, $car->fresh()->getRawOriginal());
    }

    public function test_protected_and_unknown_keys_are_rejected_even_when_null_or_mixed_with_valid_fields(): void
    {
        $owner = $this->makeUser('owner');
        $car = $this->makeCar($owner);
        Sanctum::actingAs($owner, ['mobile']);
        $fields = ['id', '_id', 'app_user_id', 'userId', 'owner_id', 'type', 'status',
            'created_at', 'updated_at', 'deleted_at', 'createdAt', 'updatedAt', 'plate', 'unexpected'];

        foreach ($fields as $field) {
            $before = $car->fresh()->getRawOriginal();
            foreach ([null, 'forbidden-change'] as $value) {
                $this->patchJson($this->url($car), ['make' => 'Honda', $field => $value])
                    ->assertUnprocessable()->assertJsonPath('errors.code', 'VALIDATION_ERROR');
                $this->assertSame($before, $car->fresh()->getRawOriginal());
            }
        }
        $this->patchJson($this->url($car), ['unknown' => 'value'])->assertUnprocessable();
        $this->assertSame($before, $car->fresh()->getRawOriginal());
    }

    public function test_unauthenticated_patch_is_401_and_does_not_modify_the_car(): void
    {
        $car = $this->makeCar($this->makeUser('owner'));
        $before = $car->getRawOriginal();
        $this->patchJson($this->url($car), ['make' => 'Honda'])
            ->assertUnauthorized()->assertJsonPath('success', false)->assertJsonPath('data', null);
        $this->assertSame($before, $car->fresh()->getRawOriginal());
    }

    public function test_missing_mobile_ability_is_403_and_does_not_modify_the_car(): void
    {
        $owner = $this->makeUser('owner');
        $car = $this->makeCar($owner);
        $before = $car->getRawOriginal();
        Sanctum::actingAs($owner, ['dashboard']);
        $this->patchJson($this->url($car), ['make' => 'Honda'])
            ->assertForbidden()->assertJsonPath('success', false)->assertJsonPath('data', null);
        $this->assertSame($before, $car->fresh()->getRawOriginal());
    }

    public function test_foreign_unknown_and_deleted_cars_share_404_before_payload_validation(): void
    {
        $owner = $this->makeUser('owner');
        $car = $this->makeCar($owner);
        $deleted = $this->makeCar($owner);
        $deleted->delete();
        $before = $car->fresh()->getRawOriginal();
        $deletedBefore = UserCar::withTrashed()->findOrFail($deleted->id)->getRawOriginal();
        Sanctum::actingAs($this->makeUser('other'), ['mobile']);

        $foreign = $this->patchJson($this->url($car), ['app_user_id' => 999, 'make' => []])
            ->assertNotFound()->assertJsonPath('success', false)->assertJsonPath('data', null)->json();
        $unknown = $this->patchJson('/api/mobile/v1/user-cars/999999999', [])->assertNotFound()->json();
        $this->assertSame($foreign, $unknown);
        Sanctum::actingAs($owner, ['mobile']);
        $trashed = $this->patchJson($this->url($deleted), ['make' => 'Honda'])->assertNotFound()->json();
        $this->assertSame($unknown, $trashed);
        $this->assertSame($before, $car->fresh()->getRawOriginal());
        $this->assertSame($deletedBefore, UserCar::withTrashed()->findOrFail($deleted->id)->getRawOriginal());
        $this->assertDatabaseCount('user_cars', 2);
    }

    public function test_wrong_principal_with_colliding_id_gets_404_without_mutation(): void
    {
        $owner = $this->makeUser('owner');
        $car = $this->makeCar($owner);
        $before = $car->getRawOriginal();
        $wrongPrincipal = new User;
        $wrongPrincipal->id = $owner->id;
        Sanctum::actingAs($wrongPrincipal, ['mobile']);
        $this->patchJson($this->url($car), ['make' => 'Honda'])->assertNotFound();
        $this->assertSame($before, $car->fresh()->getRawOriginal());
    }

    public function test_identical_values_do_not_issue_an_update_or_change_updated_at(): void
    {
        $owner = $this->makeUser('owner');
        $car = $this->makeCar($owner);
        $before = $car->getRawOriginal();
        Sanctum::actingAs($owner, ['mobile']);
        $updates = [];
        DB::listen(function (QueryExecuted $query) use (&$updates) {
            if (str_starts_with(strtolower(ltrim($query->sql)), 'update ') && str_contains($query->sql, 'user_cars')) {
                $updates[] = $query->sql;
            }
        });

        $this->patchJson($this->url($car), ['make' => 'Toyota', 'model' => 'Camry', 'year' => '2024'])->assertOk();
        $this->assertSame([], $updates);
        $this->assertSame($before, $car->fresh()->getRawOriginal());
    }

    public function test_null_to_null_is_a_no_op_preserving_updated_at(): void
    {
        $owner = $this->makeUser('owner');
        $car = $this->makeCar($owner);
        $car->forceFill(['year' => null, 'updated_at' => '2001-01-01 00:00:00'])->save();
        $before = $car->fresh()->getRawOriginal();
        Sanctum::actingAs($owner, ['mobile']);
        $this->patchJson($this->url($car), ['year' => null])->assertOk()->assertJsonPath('data.year', null);
        $this->assertSame($before, $car->fresh()->getRawOriginal());
    }

    public function test_updating_to_another_cars_values_preserves_existing_duplicate_behavior(): void
    {
        $owner = $this->makeUser('owner');
        $car = $this->makeCar($owner);
        $duplicate = $this->makeCar($owner);
        $duplicate->update(['make' => 'Honda']);
        $before = $duplicate->fresh()->getRawOriginal();
        Sanctum::actingAs($owner, ['mobile']);
        $this->patchJson($this->url($car), ['make' => 'Honda'])->assertOk();
        $this->assertSame($before, $duplicate->fresh()->getRawOriginal());
        $this->assertDatabaseCount('user_cars', 2);
    }

    public function test_create_list_and_soft_delete_remain_compatible_with_patch(): void
    {
        $owner = $this->makeUser('owner');
        Sanctum::actingAs($owner, ['mobile']);
        $created = $this->postJson('/api/mobile/v1/user-cars', ['make' => 'Toyota', 'model' => 'Camry', 'year' => '2024'])
            ->assertOk()->assertJsonPath('data.type', 'Car')->assertJsonPath('data.status', 'active');
        $id = $created->json('data.id');
        $this->patchJson('/api/mobile/v1/user-cars/'.$id, ['model' => 'Corolla'])->assertOk();
        $this->getJson('/api/mobile/v1/user-cars')->assertOk()->assertJsonPath('data.0.id', $id)
            ->assertJsonPath('data.0.model', 'Corolla');
        $this->deleteJson('/api/mobile/v1/user-cars/'.$id)->assertOk();
        $this->assertSoftDeleted('user_cars', ['id' => $id]);
        $this->getJson('/api/mobile/v1/user-cars')->assertOk()->assertJsonPath('data', []);
        $this->patchJson('/api/mobile/v1/user-cars/'.$id, ['make' => 'Honda'])->assertNotFound();
    }

    public function test_valid_patch_succeeds_through_actual_set_locale_middleware(): void
    {
        $owner = $this->makeUser('owner');
        $car = $this->makeCar($owner);
        Sanctum::actingAs($owner, ['mobile']);

        $this->patchJson($this->url($car).'?lang=ar', ['make' => 'Honda'])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.make', 'Honda')
            ->assertJsonPath('data.model', 'Camry')
            ->assertJsonPath('data.year', '2024');

        $this->patchJson($this->url($car), ['model' => 'Civic'], ['Accept-Language' => 'ar'])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.model', 'Civic');

        $this->assertDatabaseHas('user_cars', [
            'id' => $car->id,
            'app_user_id' => $owner->id,
            'make' => 'Honda',
            'model' => 'Civic',
            'year' => '2024',
        ]);
    }

    public function test_client_supplied_locale_field_is_rejected_and_does_not_mutate_car(): void
    {
        $owner = $this->makeUser('owner');
        $car = $this->makeCar($owner);
        $before = $car->getRawOriginal();
        Sanctum::actingAs($owner, ['mobile']);

        $response = $this->patchJson($this->url($car), ['make' => 'Honda', '_locale' => 'ar']);

        $response->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath('data', null)
            ->assertJsonPath('errors.code', 'VALIDATION_ERROR');
        $this->assertContains('_locale', array_column($response->json('errors.details'), 'field'));
        $this->assertSame($before, $car->fresh()->getRawOriginal());
    }

    public function test_empty_payload_is_rejected_even_when_locale_middleware_is_active(): void
    {
        $owner = $this->makeUser('owner');
        $car = $this->makeCar($owner);
        $before = $car->getRawOriginal();
        Sanctum::actingAs($owner, ['mobile']);

        $this->patchJson($this->url($car).'?lang=ar', [])
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath('data', null)
            ->assertJsonPath('errors.code', 'VALIDATION_ERROR');

        $this->patchJson($this->url($car), [], ['Accept-Language' => 'ar'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.code', 'VALIDATION_ERROR');

        $this->assertSame($before, $car->fresh()->getRawOriginal());
    }

    private function makeUser(string $label): AppUser
    {
        return AppUser::create([
            'name' => 'B59 '.$label,
            'email' => 'b59-'.$label.'@example.invalid',
            'password' => 'synthetic-test-password',
        ]);
    }

    private function makeCar(AppUser $owner): UserCar
    {
        $car = $owner->cars()->create([
            'make' => 'Toyota', 'model' => 'Camry', 'year' => '2024',
            'type' => 'Private', 'status' => 'inactive',
        ]);
        $car->forceFill([
            'created_at' => '2020-01-01 00:00:00', 'updated_at' => '2020-01-01 00:00:00',
        ])->save();

        return $car->refresh();
    }

    private function url(UserCar $car): string
    {
        return '/api/mobile/v1/user-cars/'.$car->id;
    }
}
