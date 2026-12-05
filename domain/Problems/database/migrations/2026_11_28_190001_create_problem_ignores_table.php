<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('problem_ignores', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('problem_id')->constrained('problems')->cascadeOnDelete();
            $table->string('actor_type', 16);
            $table->ulid('actor_id');
            $table->char('fingerprint', 64);
            $table->timestampsTz();

            $table->unique(['actor_type', 'actor_id', 'problem_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('problem_ignores');
    }
};
