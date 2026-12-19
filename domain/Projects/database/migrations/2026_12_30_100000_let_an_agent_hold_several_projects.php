<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Lets an agent hold a folder of several projects, one per project, and keeps when each was chosen to work in.
     */
    public function up(): void
    {
        Schema::table('project_checkouts', function (Blueprint $table): void {
            $table->timestampTz('chosen_at')->useCurrent();
        });

        DB::statement('update project_checkouts set chosen_at = created_at');
        DB::statement('drop index if exists project_checkouts_one_active');
        DB::statement("create unique index project_checkouts_one_active on project_checkouts (actor_id, project_id) where status <> 'ended'");
    }
};
