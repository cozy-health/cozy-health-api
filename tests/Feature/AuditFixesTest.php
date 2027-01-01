<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('counts each signed-out sign-in route on its own', function () {
    foreach (range(1, 5) as $i) $this->postJson('/api/v1/auth/register', [])->assertStatus(422);
    $this->postJson('/api/v1/auth/register', [])->assertStatus(429);
    $this->postJson('/api/v1/auth/forgot-password', [])->assertStatus(422);
    $this->postJson('/api/v1/auth/reset-password', [])->assertStatus(422);
});

it('counts each signed-in action on its own', function () {
    $this->actingAs(App\Models\User::factory()->create(), 'sanctum');
    foreach (range(1, 4) as $i) $this->getJson('/api/v1/wellness/streak')->assertOk();
    $this->postJson('/api/v1/emergency-email', [])->assertStatus(422);
});

it('drops the password of an unconfirmed account when its owner signs in with Google', function () {
    $user = App\Models\User::factory()->create(['email' => 'owner@gmail.com', 'password' => Illuminate\Support\Facades\Hash::make('Planted-pass-123'), 'email_verified_at' => null]);
    $user->createToken('planted');
    $this->mock(App\Services\Google\GoogleTokenVerifier::class)->shouldReceive('verify')->andReturn(['sub' => 'g-1', 'email' => 'owner@gmail.com', 'email_verified' => true, 'name' => 'Owner']);
    Illuminate\Support\Facades\Mail::fake();
    $this->postJson('/api/v1/auth/google', ['id_token' => 'x'])->assertOk();
    expect(Illuminate\Support\Facades\Hash::check('Planted-pass-123', $user->fresh()->password))->toBeFalse()
        ->and($user->tokens()->where('name', 'planted')->exists())->toBeFalse();
});
