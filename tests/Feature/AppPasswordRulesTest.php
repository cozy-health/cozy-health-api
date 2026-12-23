<?php

use App\Rules\StrongPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;

uses(RefreshDatabase::class);

function passwordPasses(string $value, bool $mixed): bool
{
    return Validator::make(['password' => $value], ['password' => [new StrongPassword(mixed: $mixed)]])->passes();
}

it('requires both letter cases, a number and a special character for app accounts', function (string $value, bool $passes) {
    expect(passwordPasses($value, true))->toBe($passes);
})->with([
    'all present' => ['Fixture7!Strong', true],
    'no capital' => ['fixture7!strong', false],
    'no small letter' => ['FIXTURE7!STRONG', false],
    'no number' => ['Fixture!Strong', false],
    'no special character' => ['Fixture7Strong', false],
    'too short' => ['Fx7!abc', false],
]);

it('keeps the earlier rule where mixed characters are not requested', function () {
    expect(passwordPasses('patientsecret947', false))->toBeTrue();
});

it('rejects a weak password at registration', function () {
    $this->postJson('/api/v1/auth/register', [
        'name' => 'Test User', 'email' => 'weak@example.com',
        'password' => 'fixture7strong', 'password_confirmation' => 'fixture7strong',
    ])->assertStatus(422)->assertJsonValidationErrors('password');
});
