<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class AchievementService
{
    public function retain(User $user): void
    {
        $progress = app(StreakService::class)->snapshot($user);
        $awards = $progress['milestones'];
        $dates = $progress['completed_dates'];
        if ($dates) $awards['first_mood'] = $dates[0];
        $journal = DB::table('journal_entries')->where('user_id', $user->id)->where('is_deleted', false)
            ->whereNull('deleted_at')->where('is_draft', false)
            ->orderBy('client_created_at')->first();
        if ($journal) $awards['first_journal'] = \Carbon\CarbonImmutable::parse($journal->client_created_at ?? $journal->created_at, 'UTC')
            ->setTimezone($user->timezone ?? 'UTC')->toDateString();
        $awards += $this->finishedChallenges($user);
        foreach ($awards as $milestone => $date) DB::table('user_achievement_awards')->insertOrIgnore([
            'user_id' => $user->id, 'milestone' => $milestone, 'earned_date' => $date,
        ]);
    }
    /** One award per finished challenge, dated by the last task the person completed. */
    private function finishedChallenges(User $user): array
    {
        $awards = [];
        $rows = DB::table('challenge_enrollments')->join('challenge_completions', 'challenge_completions.enrollment_id', '=', 'challenge_enrollments.id')
            ->where('challenge_enrollments.user_id', $user->id)
            ->get(['challenge_enrollments.challenge_id', 'challenge_enrollments.definition', 'challenge_completions.day', 'challenge_completions.completed_at']);
        foreach ($rows->groupBy('challenge_id') as $id => $completions) {
            $tasks = count(json_decode($completions->first()->definition, true)['tasks'] ?? []);
            $done = $completions->pluck('day')->unique()->filter(fn ($day) => $day <= $tasks)->count();
            if ($tasks === 0 || $done < $tasks) continue;
            $awards["challenge_$id"] = \Carbon\CarbonImmutable::parse($completions->max('completed_at'), 'UTC')
                ->setTimezone($user->timezone ?? 'UTC')->toDateString();
        }
        return $awards;
    }
}
