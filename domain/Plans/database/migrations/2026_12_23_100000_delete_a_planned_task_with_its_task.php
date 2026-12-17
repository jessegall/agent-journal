<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ties each planned task to its task, so deleting the task takes it off every plan in the same transaction.
     */
    public function up(): void
    {
        DB::statement('delete from plan_phase_tasks where task_id not in (select id from tasks)');

        Schema::table('plan_phase_tasks', function (Blueprint $table): void {
            $table->char('task_id', 26)->change();

            $table->foreign('task_id')->references('id')->on('tasks')->cascadeOnDelete();
        });
    }
};
