<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps the first agent that used a Docker store, and whether another did. A store that is there counts as used by
 * others, as does one written without saying.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('project_docker_stores', static function (Blueprint $table): void {
            $table->ulid('first_actor_id')->nullable();
            $table->boolean('has_other_actors')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('project_docker_stores', static function (Blueprint $table): void {
            $table->dropColumn(['first_actor_id', 'has_other_actors']);
        });
    }
};
