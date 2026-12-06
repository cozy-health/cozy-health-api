<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const CHALLENGES = [
        'three-mood-check-ins' => ['Three mood check-ins', 'Check in on three different days within a week.', 7, ['First check-in', 'Second check-in', 'Third check-in']],
        'two-minute-breathing' => ['Two-minute breathing break', 'Take two minutes for a guided breathing break.', 1, ['Finish the guided breathing break']],
        'journal-reflection' => ['One journal reflection', 'Write and save one journal entry at your own pace.', 1, ['Save a written reflection']],
    ];

    public function up(): void
    {
        foreach (self::CHALLENGES as $slug => [$name, $description, $duration, $tasks]) {
            DB::table('wellness_challenges')->insertOrIgnore([
                'slug' => $slug, 'name' => $name, 'description' => $description,
                'tasks' => json_encode($tasks, JSON_THROW_ON_ERROR),
                'duration_days' => $duration, 'is_active' => true,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('wellness_challenges')->whereIn('slug', array_keys(self::CHALLENGES))
            ->whereNotIn('id', DB::table('challenge_enrollments')->select('challenge_id'))
            ->delete();
    }
};
