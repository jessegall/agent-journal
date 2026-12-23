<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The addresses agents requested for a profile, with what a user decided about them.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profile_address_requests', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('profile_id')->constrained('profiles')->cascadeOnDelete();
            $table->string('actor_id', 64)->index();

            $table->jsonb('joined_actor_ids')->default('[]');
            $table->jsonb('addresses');
            $table->text('reason');
            $table->string('status', 16)->index();
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profile_address_requests');
    }
};
