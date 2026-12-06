<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

it('counts distinct local check-in days and completed reflections for the enrolled account', function () {
    config(['plan_access.enabled' => false]);
    $this->travelTo(now()->setDate(2026, 12, 6)->setTime(10, 0));
    $user = User::factory()->create(['timezone' => 'Africa/Lagos']);
    Sanctum::actingAs($user);
    $path = '/api/v1/wellness/challenges';
    $catalog = fn () => collect($this->getJson($path)->assertOk()->json('data'))->keyBy('activity');
    $ids = $catalog()->map(fn ($challenge) => $challenge['id']);
    foreach (['mood', 'journal', 'breathing'] as $activity) {
        $this->postJson($path.'/'.$ids[$activity].'/enroll')->assertOk();
    }
    $other = User::factory()->create();
    $checkIn = fn ($owner, $time) => DB::table('mood_entries')->insert([
        'id' => (string) Str::uuid(), 'user_id' => $owner->id,
        'mood' => 'good', 'intensity' => 3, 'client_created_at' => $time,
        'created_at' => now(), 'updated_at' => now(),
    ]);
    $checkIn($user, now()->subSecond());
    $checkIn($user, now());
    $checkIn($user, now());
    $checkIn($other, now());
    $this->travel(1)->days();
    $checkIn($user, now());
    $this->travel(1)->days();
    $checkIn($user, now());
    $this->postJson('/api/v1/journal-entries', [
        'id' => (string) Str::uuid(), 'type' => 'free', 'body' => 'Today I paused.',
        'is_draft' => false, 'client_created_at' => now()->toIso8601String(),
    ])->assertOk();
    $this->postJson($path.'/'.$ids['mood'].'/complete', ['day' => 1])->assertUnprocessable();
    $this->postJson($path.'/'.$ids['breathing'].'/complete', ['day' => 1, 'elapsed_seconds' => 119])->assertUnprocessable();
    for ($retry = 0; $retry < 2; $retry++) {
        $this->postJson($path.'/'.$ids['breathing'].'/complete', ['day' => 1, 'elapsed_seconds' => 120])->assertOk();
    }
    $progress = $catalog();
    expect($progress['mood']['completed_days'])->toBe([1, 2, 3])
        ->and($progress['journal']['completed_days'])->toBe([1])
        ->and($progress['breathing']['completed_days'])->toBe([1]);
    $this->assertDatabaseCount('challenge_completions', 1);
    Sanctum::actingAs($other);
    expect($catalog()['mood']['enrolled'])->toBeFalse();
});
