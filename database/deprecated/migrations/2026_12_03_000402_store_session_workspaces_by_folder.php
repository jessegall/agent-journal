<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * A start's frozen workspace names its project's folder: a workspace stored with a source and an environment keeps its
 * source id as its folder id, so every stored policy still reads.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            UPDATE session_policies
            SET execution_policy = jsonb_set(
                execution_policy::jsonb #- '{workspace,source_type}' #- '{workspace,source_id}' #- '{workspace,environment_id}',
                '{workspace,folder_id}',
                execution_policy::jsonb -> 'workspace' -> 'source_id'
            )::json
            WHERE jsonb_typeof(execution_policy::jsonb -> 'workspace') = 'object'
                AND jsonb_exists(execution_policy::jsonb -> 'workspace', 'source_id')
            SQL);
    }

    /**
     * The earlier shape is not written again: nothing reads it any more.
     */
    public function down(): void {}
};
