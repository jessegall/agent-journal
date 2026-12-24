<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Shares each note that exists with its project, as every agent of that project found it until now.
     */
    public function up(): void
    {
        foreach (DB::table('notes')->whereNotNull('project_id')->get(['id', 'actor_id', 'project_id']) as $note) {
            DB::table('record_shares')->insertOrIgnore([
                'id' => (string) Str::ulid(),
                'actor_id' => $note->actor_id,
                'record_type' => 'note',
                'record_id' => $note->id,
                'audience_type' => 'project',
                'audience_id' => $note->project_id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
};
