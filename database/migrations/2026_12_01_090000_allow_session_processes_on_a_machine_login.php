<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * A start that runs from a machine signs in with that machine's own login, so it has no saved account: its account
 * columns are all set for a saved account and all empty for a machine login, never partly.
 */
return new class extends Migration
{
    private const array ACCOUNT_COLUMNS = ['account_type', 'account_id', 'account_generation', 'directory'];

    public function up(): void
    {
        foreach (self::ACCOUNT_COLUMNS as $column) {
            DB::statement("alter table session_processes alter column {$column} drop not null");
        }

        DB::statement(<<<'SQL'
            alter table session_processes add constraint session_processes_account_whole check (
                (account_type is null) = (account_id is null)
                and (account_id is null) = (account_generation is null)
                and (account_generation is null) = (directory is null)
                and (account_id is not null or host_id is not null)
            )
            SQL);
    }
};
