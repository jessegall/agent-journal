<?php

declare(strict_types=1);

use App\Engine\Updates\Attributes\RunsBesideOldVersion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps the yes a user gives to a plan before it is written, and which yes approved a plan.
 */
return new #[RunsBesideOldVersion('A new table and a new column that may be empty.')] class extends Migration
{
    public function up(): void
    {
        Schema::create('plan_approvals', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->ulid('actor_id');
            $table->string('subject_type', 64);
            $table->string('subject_id', 64);
            $table->ulid('plan_id')->nullable()->unique();
            $table->timestamp('withdrawn_at')->nullable();
            $table->timestamps();
            $table->index(['subject_type', 'subject_id']);
        });

        // One yes of a user about a record waits for its plan at a time.
        DB::statement(<<<'SQL'
            CREATE UNIQUE INDEX plan_approvals_open ON plan_approvals (actor_id, subject_type, subject_id)
            WHERE plan_id IS NULL AND withdrawn_at IS NULL
            SQL);

        Schema::table('plans', function (Blueprint $table): void {
            $table->ulid('approval_id')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('plans', function (Blueprint $table): void {
            $table->dropColumn('approval_id');
        });

        Schema::drop('plan_approvals');
    }
};
