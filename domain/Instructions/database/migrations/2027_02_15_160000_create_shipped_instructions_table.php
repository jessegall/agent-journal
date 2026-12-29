<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The shipped pieces of instructions, so a user can change one and an update leaves it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipped_instructions', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('name');
            $table->text('body');
            $table->string('shipped_key')->unique();
            $table->jsonb('shipped_digests')->default('{}');
            $table->jsonb('offered_digests')->default('{}');
            $table->jsonb('changed_parts')->default('[]');
            $table->jsonb('replaced_parts')->default('{}');
            $table->timestampTz('removed_at')->nullable();
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipped_instructions');
    }
};
