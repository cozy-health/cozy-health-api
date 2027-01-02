<?php

namespace Tests\Feature;

use App\Models\MoodEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LegacyMoodSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_mood_with_an_old_style_id_can_still_be_edited(): void
    {
        $user = User::factory()->create();
        MoodEntry::withoutGlobalScope('user')->forceCreate(['id' => '1759000000000', 'user_id' => $user->id, 'mood' => 'happy', 'intensity' => 6, 'sleep_quality' => -1]);
        Sanctum::actingAs($user);

        $edit = fn (array $data) => $this->postJson('/api/v1/sync/batch', ['operations' => [[
            'type' => 'mood_entry', 'action' => 'upsert', 'id' => '1759000000000',
            'data' => [...$data, 'client_updated_at' => now()->addMinute()->toIso8601String()],
        ]]])->assertOk();

        $edit(['mood' => 'sad', 'intensity' => 4, 'sleep_quality' => -1])->assertJsonPath('data.results.0.success', true);
        $this->assertSame('sad', MoodEntry::withoutGlobalScope('user')->find('1759000000000')->mood);

        // A value the edit really changes is still judged.
        $edit(['intensity' => 99])->assertJsonPath('data.results.0.error_code', 'invalid_payload');
    }
}
