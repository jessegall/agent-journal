<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps what each blocked task waits for and why, how often a task came back from who had it, and moves the reason of a blocked task out of its outcome.
 */
return new class extends Migration
{
    /**
     * @return void
     */
    public function up(): void
    {
        Schema::create('task_waits', static function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('task_id')->constrained('tasks')->cascadeOnDelete();
            $table->string('type');
            $table->string('subject_id');
            $table->text('value')->nullable();
            $table->ulid('actor_id');
            $table->boolean('is_met')->default(false);
            $table->timestamps();
            $table->index(['type', 'subject_id', 'is_met']);
            $table->index('task_id');
        });

        Schema::table('tasks', static function (Blueprint $table): void {
            $table->text('blocked_reason')->nullable();
            $table->string('opens_when')->default('all');
            $table->boolean('is_woken')->default(false);
            $table->unsignedInteger('returns')->default(0);
        });

        DB::table('tasks')->where('status', 'blocked')->update([
            'blocked_reason' => DB::raw('outcome'),
            'outcome' => null,
        ]);
    }

    /**
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists('task_waits');

        Schema::table('tasks', static function (Blueprint $table): void {
            $table->dropColumn(['blocked_reason', 'opens_when', 'is_woken', 'returns']);
        });
    }
};
