<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Names the type of actor in every stored test case that left it out, which meant an agent.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            update script_test_runs set results = (
                select coalesce(jsonb_agg(
                    case when result #>> '{case,actorType}' is null
                        then jsonb_set(result, '{case,actorType}', '"Agent"')
                        else result
                    end order by position
                ), '[]')
                from jsonb_array_elements(results) with ordinality as listed(result, position)
            )
            SQL);
    }
};
