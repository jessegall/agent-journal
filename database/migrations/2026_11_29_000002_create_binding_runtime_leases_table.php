<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('binding_runtime_leases', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('binding_id')->index()->constrained('project_bindings')->restrictOnDelete();
            $table->string('runtime_id');
            $table->unsignedInteger('runtime_generation');
            $table->foreignUlid('grant_id')->constrained('placement_grants')->restrictOnDelete();
            $table->timestampTz('expires_at');
            $table->timestampTz('stop_confirmed_at')->nullable();
            $table->timestampTz('revoked_at')->nullable();
            $table->timestampsTz();
            // One lease a runtime holds in each of its generations.
            $table->unique(['runtime_id', 'runtime_generation']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('binding_runtime_leases');
    }
};
