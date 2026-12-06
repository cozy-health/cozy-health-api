<?php

namespace App\Services;

use App\Models\JournalEntry;
use App\Models\MoodEntry;
use App\Models\User;
use Carbon\CarbonImmutable;

class ActivityChallengeProgress
{
    public function activity(string $slug): ?string
    {
        return match ($slug) {
            'three-mood-check-ins' => 'mood',
            'two-minute-breathing' => 'breathing',
            'journal-reflection' => 'journal',
            default => null,
        };
    }

    public function count(User $user, object $enrollment, string $activity): int
    {
        $start = CarbonImmutable::parse($enrollment->created_at);
        if ($activity === 'journal') {
            return (int) JournalEntry::where('user_id', $user->id)->where('is_deleted', false)
                ->where('is_draft', false)->whereNotNull('body')->whereRaw("TRIM(body) <> ''")
                ->whereRaw('COALESCE(client_created_at, created_at) BETWEEN ? AND ?', [$start, now()])
                ->exists();
        }

        $timezone = $user->timezone ?? 'UTC';
        $end = $start->setTimezone($timezone)->startOfDay()->addDays(7)->utc();
        $days = MoodEntry::where('user_id', $user->id)->where('is_deleted', false)
            ->whereRaw('COALESCE(client_created_at, created_at) >= ?', [$start])
            ->whereRaw('COALESCE(client_created_at, created_at) < ?', [$end])
            ->whereRaw('COALESCE(client_created_at, created_at) <= ?', [now()])
            ->get(['client_created_at', 'created_at'])
            ->map(fn ($entry) => ($entry->client_created_at ?? $entry->created_at)->copy()
                ->setTimezone($timezone)->toDateString())
            ->unique();

        return min(3, $days->count());
    }
}
