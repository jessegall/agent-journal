<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const array PROFILE_KEYS = [
        'read-only-helper' => 'read-only-subagent',
        'writing-helper' => 'writing-subagent',
    ];

    private const array PROFILE_REFERENCES = [
        'agents',
        'agent_sessions',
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
        foreach ($keys as $from => $to) {
            foreach (self::PROFILE_REFERENCES as $table) {
                DB::table($table)->where('profile_key', $from)->update(['profile_key' => $to]);
            }
        }
    }
};
