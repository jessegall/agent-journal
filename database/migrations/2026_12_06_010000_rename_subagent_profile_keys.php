<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const array PROFILE_KEYS = [
        'read-only-helper' => 'read-only-subagent',
        'writing-helper' => 'writing-subagent',
    ];

    private const array PROFILE_REFERENCES = [
        'agents',
        'agent_sessions',
        'profile_drafts',
        'profile_draft_revisions',
        'profile_revision_retirements',
        'profile_runs',
        'script_editor_bindings',
        'script_test_runs',
        'session_policies',
    ];

    public function up(): void
    {
        $this->renameProfiles(self::PROFILE_KEYS);
    }

    public function down(): void
    {
        $this->renameProfiles(array_flip(self::PROFILE_KEYS));
    }

    /** @param  array<string, string>  $keys */
    private function renameProfiles(array $keys): void
    {
        Schema::table('profile_draft_revisions', fn (Blueprint $table) => $table->dropForeign(['profile_key']));

        foreach ($keys as $from => $to) {
            DB::table('profiles')->where('key', $from)->update(['key' => $to]);

            foreach (self::PROFILE_REFERENCES as $table) {
                DB::table($table)->where('profile_key', $from)->update(['profile_key' => $to]);
            }
        }

        Schema::table('profile_draft_revisions', function (Blueprint $table): void {
            $table->foreign('profile_key')->references('profile_key')->on('profile_drafts')->cascadeOnDelete();
        });
    }
};
