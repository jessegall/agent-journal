<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Creates the subagents that wait until their parent's terminal starts them, so a restart of the journal loses
     * none.
     */
    public function up(): void
    {
        Schema::create('waiting_subagents', static function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->foreignUlid('run_id')->unique()->constrained('driver_runs')->cascadeOnDelete();
            $table->string('parent_actor_id')->index();
            $table->text('payload');

            $table->boolean('is_taken')->default(false);
            $table->unsignedSmallInteger('tries')->default(1);
            $table->timestampTz('told_at');
            $table->timestampTz('created_at');
        });
    }
};
