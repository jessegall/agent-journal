<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Names the state that has an agent validate its changes after what it does, and its end as a question.
     */
    public function up(): void
    {
        DB::statement(<<<'SQL'
            update actor_frames
            set type = 'profiles.validate_changes',
                data = ((data::jsonb - 'done') || jsonb_build_object('isDone', coalesce(data::jsonb -> 'done', 'false'::jsonb)))::json
            where type = 'profiles.check_changes'
            SQL);
    }
};
