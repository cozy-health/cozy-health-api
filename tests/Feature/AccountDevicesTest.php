<?php

use App\Models\User;
use App\Services\AuthSessions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

it('groups repeated sign-ins and revokes the device without erasing its history', function () {
    config(['signin_security.enabled' => false]);
    Mail::fake();
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $issue = fn (User $user, string $id, string $name) => app(AuthSessions::class)->issue(
        $user, Request::create('/', 'POST', ['device_id' => $id, 'device_name' => $name])
    );
    $first = $issue($owner, 'installed-tablet', 'Tablet');
    $second = $issue($owner, 'installed-tablet', 'Tablet');
    $current = $issue($owner, 'installed-phone', 'Phone');
    $foreign = $issue($other, 'installed-tablet', 'Other account');
    $grouped = '/api/v1/me/sessions?group_by=device';
    $rows = $this->withToken($current['token'])->getJson($grouped)
        ->assertOk()->assertJsonCount(2, 'data')->json('data');
    $tablet = collect($rows)->firstWhere('device', 'Tablet');
    expect($tablet['signed_in'])->toBeTrue();
    expect(collect($rows)->firstWhere('device', 'Phone')['is_current'])->toBeTrue();

    app('auth')->forgetGuards();
    $this->withToken($foreign['token'])->deleteJson('/api/v1/me/sessions/'.$tablet['id'])->assertNotFound();
    app('auth')->forgetGuards();
    $this->withToken($current['token'])->deleteJson('/api/v1/me/sessions/'.$tablet['id'])->assertOk();
    app('auth')->forgetGuards();
    $rows = $this->getJson($grouped)->assertOk()->assertJsonCount(2, 'data')->json('data');
    expect(collect($rows)->firstWhere('id', $tablet['id'])['signed_in'])->toBeFalse();
    foreach ([$first, $second] as $session) {
        expect(DB::table('refresh_tokens')->where('token_hash', hash('sha256', $session['refresh_token']))
            ->value('revoked_at'))->not->toBeNull();
        app('auth')->forgetGuards();
        $this->withToken($session['token'])->getJson($grouped)->assertUnauthorized();
    }
});
