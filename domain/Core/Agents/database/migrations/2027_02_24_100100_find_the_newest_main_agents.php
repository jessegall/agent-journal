<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Finds the newest agents no other agent started, which are few among all agents.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('create index agents_main_number_index on agents (number) where start_type is null');
    }
};
