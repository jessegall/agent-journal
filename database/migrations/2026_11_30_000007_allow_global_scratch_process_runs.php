<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('alter table process_runs alter column project_id drop not null');
        DB::statement('alter table process_outputs alter column project_id drop not null');
        DB::statement('create unique index process_runs_scratch_admission_unique
            on process_runs (actor_type, actor_id, admission_id) where project_id is null');
    }
};
