<?php

declare(strict_types=1);

use App\Engine\Updates\Attributes\RunsBesideOldVersion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps each agent that dropped out in the middle of work, until it came back.
 */
return new #[RunsBesideOldVersion('Makes a new table the old version never reads.')] class extends Migration
{
    public function up(): void
    {
        Schema::create('agent_restarts', static function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('actor_id', 64)->unique();
            $table->string('run_id', 64);
            $table->jsonb('records')->default('[]');
            $table->unsignedSmallInteger('tries')->default(0);
            $table->timestamp('due_at')->nullable()->index();
            $table->timestamp('given_up_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agent_restarts');
    }
};
