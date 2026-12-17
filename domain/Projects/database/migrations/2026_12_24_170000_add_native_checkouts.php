<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Gives each checkout a role, the checkout it shares and the native child's run it was shared for, and creates one
     * record per run of the exact checkout the run mounted.
     */
    public function up(): void
    {
        Schema::table('project_checkouts', function (Blueprint $table): void {
            $table->string('role', 20)->default('ordinary');
            $table->ulid('shared_from_id')->nullable();
            $table->string('occurrence', 191)->nullable();

            $table->unique(['actor_id', 'occurrence']);
        });

        Schema::create('project_run_checkouts', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->ulid('project_id');
            $table->ulid('driver_run_id')->unique();
            $table->ulid('actor_id');
            $table->ulid('checkout_id');
            $table->ulid('storage_id');

            $table->string('storage_generation');
            $table->ulid('source_id');
            $table->string('mount_digest', 64);
            $table->timestamps();

            $table->foreign('project_id')->references('id')->on('projects')->cascadeOnDelete();
        });
    }
};
