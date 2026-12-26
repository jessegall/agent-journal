<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Takes the edits of others out of the count of an agent: each agent counts its own.
     */
    public function up(): void
    {
        DB::table('actor_frames')->where('type', 'tasks.log')->update([
            'data' => DB::raw("(data::jsonb - 'subagentEdits')::json"),
        ]);
    }
};
