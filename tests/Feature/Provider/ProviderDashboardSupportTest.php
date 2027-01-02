<?php

namespace Tests\Feature\Provider;

use App\Models\{JournalEntry, MoodEntry, ProviderAccessLog, ProviderMessage, User};
use App\Services\Provider\ProviderAudit;
use Illuminate\Support\Str;

class ProviderDashboardSupportTest extends ProviderDataTestCase
{
    public function test_repeated_reads_log_once_per_window_but_changes_always_log(): void
    {
        $provider = $this->provider();
        $link = $this->link($provider, User::factory()->create());
        $path = "/api/v1/provider/conversations/{$link->id}/messages";
        $reads = fn () => ProviderAccessLog::where('action', 'view')->where('resource_type', 'message')->count();

        $this->asProvider($provider)->getJson($path)->assertOk();
        $this->getJson($path)->assertOk();
        $this->assertSame(1, $reads());

        $this->travel(ProviderAudit::REPEAT_READ_MINUTES + 1)->minutes();
        $this->getJson($path)->assertOk();
        $this->assertSame(2, $reads());

        foreach (['one', 'two'] as $text) {
            $this->postJson($path, ['client_id' => (string) Str::uuid(), 'content' => $text])->assertCreated();
        }
        $this->assertSame(2, ProviderAccessLog::where('action', 'create')->where('resource_type', 'message')->count());
    }

    public function test_conversation_list_previews_the_latest_message_for_the_provider_only(): void
    {
        $provider = $this->provider();
        $user = User::factory()->create();
        $link = $this->link($provider, $user);
        $this->asProvider($provider)->getJson('/api/v1/provider/conversations')->assertOk()
            ->assertJsonPath('0.last_message', null);
        $this->assertDatabaseMissing('provider_access_logs', ['resource_type' => 'message']);

        ProviderMessage::create(['provider_client_link_id' => $link->id, 'sender' => 'patient',
            'client_id' => (string) Str::uuid(), 'content' => str_repeat('a', 200)]);
        $this->getJson('/api/v1/provider/conversations')->assertOk()
            ->assertJsonPath('0.last_message.sender', 'patient')
            ->assertJsonPath('0.last_message.text', str_repeat('a', 80).'...');
        $this->getJson('/api/v1/provider/conversations')->assertOk();
        $this->assertSame(1, ProviderAccessLog::where('action', 'list')->where('resource_type', 'message')->count());

        $this->app['auth']->forgetGuards();
        $this->withToken($user->createToken('test')->plainTextToken)
            ->getJson('/api/v1/provider-conversations')->assertOk()->assertJsonMissingPath('0.last_message');
    }

    public function test_assessment_list_shows_the_first_name_only(): void
    {
        $provider = $this->provider();
        $user = User::factory()->create(['name' => 'Fictional Surname']);
        $link = $this->link($provider, $user, ['consent_quizzes' => true]);
        $attempt = (string) Str::uuid();
        \App\Models\QuizAttempt::create(['id' => $attempt, 'user_id' => $user->id, 'quiz_slug' => 'sleep', 'quiz_title' => 'Sleep',
            'answers' => [], 'score' => 1, 'maximum_score' => 21, 'completed_at' => now(), 'validated_at' => now()]);
        \Illuminate\Support\Facades\DB::table('quiz_shares')->insert(['quiz_attempt_id' => $attempt, 'provider_id' => $provider->id,
            'user_id' => $user->id, 'link_id' => $link->id, 'consented_at' => now(), 'revision' => 1, 'created_at' => now(), 'updated_at' => now()]);

        $response = $this->asProvider($provider)->getJson('/api/v1/provider/quiz-shares')->assertOk()
            ->assertJsonPath('data.0.sender', 'Fictional');
        $this->assertStringNotContainsString('Surname', $response->getContent());
    }

    public function test_no_reply_clears_until_the_patient_writes_again(): void
    {
        $provider = $this->provider();
        $link = $this->link($provider, User::factory()->create());
        $send = fn (string $sender) => ProviderMessage::create(['provider_client_link_id' => $link->id, 'sender' => $sender,
            'client_id' => (string) Str::uuid(), 'content' => 'Fictional']);
        $first = $send('patient');
        $path = "/api/v1/provider/conversations/{$link->id}/no-reply";

        $this->asProvider($provider)->getJson('/api/v1/provider/conversations')->assertJsonPath('0.needs_reply', true);
        $this->postJson($path, ['through' => $first->id])->assertOk();
        $this->getJson('/api/v1/provider/conversations')->assertJsonPath('0.needs_reply', false);
        $this->assertDatabaseHas('provider_access_logs', ['action' => 'update', 'resource_type' => 'message']);

        $send('patient');
        $this->getJson('/api/v1/provider/conversations')->assertJsonPath('0.needs_reply', true);
        $reply = $send('provider');
        $this->getJson('/api/v1/provider/conversations')->assertJsonPath('0.needs_reply', false);
        $this->postJson($path, ['through' => $reply->id])->assertNotFound();

        $this->app['auth']->forgetGuards();
        $this->asProvider($this->provider())->postJson($path, ['through' => $first->id])->assertNotFound();
    }

    public function test_client_list_has_seven_days_only_when_moods_are_shared(): void
    {
        $provider = $this->provider();
        $user = User::factory()->create(['timezone' => 'UTC']);
        $link = $this->link($provider, $user, ['consent_moods' => true]);
        MoodEntry::create(['id' => (string) Str::uuid(), 'user_id' => $user->id, 'mood' => 'anxious', 'intensity' => 5]);

        $this->asProvider($provider)->getJson('/api/v1/provider/clients')->assertOk()
            ->assertJsonCount(7, '0.mood_summary.days')
            ->assertJsonPath('0.mood_summary.days.6.check_ins', 1)
            ->assertJsonPath('0.mood_summary.days.6.negative_check_ins', 1)
            ->assertJsonPath('0.mood_summary.days.0.check_ins', 0);

        $link->update(['consent_moods' => false]);
        $this->getJson('/api/v1/provider/clients')->assertOk()->assertJsonPath('0.mood_summary', null);
    }

    public function test_each_day_carries_its_newest_mood(): void
    {
        $this->travelTo('2027-01-02 20:00:00');
        $provider = $this->provider();
        $user = User::factory()->create(['timezone' => 'UTC']);
        $this->link($provider, $user, ['consent_moods' => true]);
        // Saved newest first, so the result cannot depend on row order.
        foreach ([['Angry', 7, '18:00:00'], ['good', 4, '08:00:00']] as [$mood, $intensity, $time]) {
            MoodEntry::create(['id' => (string) Str::uuid(), 'user_id' => $user->id, 'mood' => $mood,
                'intensity' => $intensity, 'client_created_at' => "2027-01-02 $time"]);
        }

        $this->asProvider($provider)->getJson('/api/v1/provider/clients')->assertOk()
            ->assertJsonPath('0.mood_summary.latest_mood', 'angry')
            ->assertJsonPath('0.mood_summary.days.6.latest_mood', 'angry')
            ->assertJsonPath('0.mood_summary.days.6.latest_intensity', 7)
            ->assertJsonPath('0.mood_summary.days.6.check_ins', 2)
            ->assertJsonPath('0.mood_summary.days.5.latest_mood', null);
        $this->getJson("/api/v1/provider/clients/{$user->id}/insights?period=week")->assertOk()
            ->assertJsonPath('data.buckets.6.latest_mood', 'angry');
    }

    public function test_journal_copy_list_is_consent_and_provider_scoped_and_has_no_text(): void
    {
        $provider = $this->provider();
        $user = User::factory()->create();
        $link = $this->link($provider, $user, ['consent_journals' => true]);
        $entry = JournalEntry::create(['id' => (string) Str::uuid(), 'user_id' => $user->id,
            'type' => 'free', 'title' => 'Fictional reflection', 'body' => 'A fictional private reflection.', 'is_draft' => false]);
        $shares = "/api/v1/provider-conversations/{$link->id}/journal-shares";
        $this->withToken($user->createToken('test')->plainTextToken);
        $revision = $this->getJson("$shares/preview?journal_id={$entry->id}")->assertOk()->json('revision');
        $id = $this->postJson($shares, ['journal_id' => $entry->id, 'expected_revision' => $revision,
            'client_id' => (string) Str::uuid(), 'confirmed' => true])->assertCreated()->json('share_id');

        $list = "/api/v1/provider/clients/{$user->id}/journal-shares";
        $this->app['auth']->forgetGuards();
        $response = $this->asProvider($provider)->getJson($list)->assertOk()
            ->assertJsonPath('data.0.id', $id)->assertJsonPath('data.0.conversation_id', $link->id)
            ->assertJsonPath('data.0.title', 'Fictional reflection')->assertJsonPath('data.0.word_count', 4)
            ->assertJsonPath('data.0.duration', null)->assertJsonMissingPath('data.0.body');
        $this->assertStringNotContainsString($entry->body, $response->getContent());

        $this->app['auth']->forgetGuards();
        $this->asProvider($this->provider())->getJson($list)->assertNotFound();

        $link->update(['consent_journals' => false]);
        $this->app['auth']->forgetGuards();
        $this->asProvider($provider)->getJson($list)->assertNotFound();
    }
}
