<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('script_test_runs', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('profile_key');
            $table->unsignedInteger('profile_revision');
            $table->unsignedBigInteger('working_version');
            $table->json('script_source');
            $table->json('compiled');
            $table->json('admitted_commands');
            $table->json('access');
            $table->json('scenario');
            $table->json('frame');
            $table->char('catalogue_digest', 64);
            $table->string('author_type', 16);
            $table->string('author_id');
            $table->boolean('cancelled')->default(false);
            $table->timestampsTz();
            $table->index(['profile_key', 'id']);
        });

        Schema::create('script_test_steps', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('run_id')->constrained('script_test_runs')->cascadeOnDelete();
            $table->unsignedSmallInteger('ordinal');
            $table->json('result');
            $table->timestampsTz();
            $table->unique(['run_id', 'ordinal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('script_test_steps');
        Schema::dropIfExists('script_test_runs');
    }
};
