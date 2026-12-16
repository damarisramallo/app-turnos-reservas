<?php

use App\Enums\ActiveStatus;
use App\Models\Establishment;
use App\Models\EstablishmentUser;
use App\Models\User;
use Illuminate\Database\QueryException;

it('creates an active link between a user and an establishment', function () {
    $link = EstablishmentUser::factory()->create();

    expect($link->status)->toBe(ActiveStatus::Active)
        ->and($link->getTable())->toBe('establishment_user')
        ->and($link->user)->toBeInstanceOf(User::class)
        ->and($link->establishment)->toBeInstanceOf(Establishment::class);
});

it('rejects a duplicate user and establishment pair', function () {
    $user = User::factory()->create();
    $establishment = Establishment::factory()->create();

    EstablishmentUser::factory()->for($user)->for($establishment)->create();

    expect(fn () => EstablishmentUser::factory()->for($user)->for($establishment)->create())
        ->toThrow(QueryException::class);
});

it('allows the same user to be linked to different establishments', function () {
    $user = User::factory()->create();
    $firstEstablishment = Establishment::factory()->create();
    $secondEstablishment = Establishment::factory()->create();

    $first = EstablishmentUser::factory()->for($user)->for($firstEstablishment)->create();
    $second = EstablishmentUser::factory()->for($user)->for($secondEstablishment)->create();

    expect($first->status)->toBe(ActiveStatus::Active)
        ->and($second->status)->toBe(ActiveStatus::Active)
        ->and($first->establishment_id)->not->toBe($second->establishment_id);
});

it('allows different users in the same establishment', function () {
    $firstUser = User::factory()->create();
    $secondUser = User::factory()->create();
    $establishment = Establishment::factory()->create();

    $first = EstablishmentUser::factory()->for($firstUser)->for($establishment)->create();
    $second = EstablishmentUser::factory()->for($secondUser)->for($establishment)->create();

    expect($first->user_id)->not->toBe($second->user_id)
        ->and($first->establishment_id)->toBe($second->establishment_id);
});

it('restricts deleting users and establishments that have links', function () {
    $user = User::factory()->create();
    $establishment = Establishment::factory()->create();

    EstablishmentUser::factory()->for($user)->for($establishment)->create();

    expect(fn () => $user->delete())
        ->toThrow(QueryException::class)
        ->and(fn () => $establishment->delete())
        ->toThrow(QueryException::class);

    expect(EstablishmentUser::query()->count())->toBe(1);
});

it('can create an inactive link for tests', function () {
    $link = EstablishmentUser::factory()->inactive()->create();

    expect($link->status)->toBe(ActiveStatus::Inactive);
});
