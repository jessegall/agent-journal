<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Keeps the decision and the additional places an automation reaches. */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('automations')->whereRaw("jsonb_exists(action -> 'input', 'to')")->update([
            'action' => DB::raw("action #- '{input,to}'"),
        ]);

        Schema::table('automations', static function (Blueprint $table): void {
            $table->string('decision')->default('none');
            $table->string('editor_actor_id', 64)->nullable();
            $table->string('approver_actor_id', 64)->nullable();
            $table->string('said_place')->nullable();
            $table->string('destination')->nullable()->index();
        });

        DB::statement(
            'CREATE INDEX automations_waiting_elsewhere ON automations (said_place, said_word, status, said_actor_id)
             WHERE said_place IS NOT NULL',
        );

        Schema::table('automation_runs', static function (Blueprint $table): void {
            $table->string('source_place')->nullable();
            $table->string('destination_place')->nullable();
        });
    }
};
