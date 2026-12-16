<?php

use App\Enums\UserStatus;
use App\Models\Establishment;
use App\Models\EstablishmentUser;
use App\Models\User;

it('creates active users by default', function () {
    $user = User::factory()->create();

    expect($user->status)->toBe(UserStatus::Active)
        ->and($user->isEnabledForLink())->toBeTrue();
});

it('keeps the default establishment timezone', function () {
    $establishment = Establishment::factory()->create();

    expect($establishment->timezone)->toBe('America/Argentina/Buenos_Aires');
});

it('disables links for users that are not active', function (UserStatus $status) {
    $user = User::factory()->create(['status' => $status]);

    expect($user->status)->toBe($status)
        ->and($user->isEnabledForLink())->toBeFalse();
})->with([
    'suspended' => UserStatus::Suspended,
    'blocked' => UserStatus::Blocked,
    'pending deletion' => UserStatus::PendingDeletion,
]);

it('provides suspended and blocked factory states', function () {
    expect(User::factory()->suspended()->create()->status)->toBe(UserStatus::Suspended)
        ->and(User::factory()->blocked()->create()->status)->toBe(UserStatus::Blocked);
});

it('links a user to establishments through the user relation', function () {
    $user = User::factory()->create();
    EstablishmentUser::factory()->for($user)->create();

    expect($user->establishmentLinks()->count())->toBe(1);
});
