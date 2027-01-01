<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('test_library_loans', static function (Blueprint $table): void {
            $table->boolean('is_requested')->default(false);

            $table->ulid('requester_actor_id')->nullable();
            $table->ulid('holder_actor_id')->nullable();

            $table->integer('holder_revision')->default(0);
            $table->integer('priority')->default(20);

            $table->string('pause_reason', 200)->nullable();

            $table->boolean('is_woken')->default(false);
            $table->boolean('is_nobody_noted')->default(false);

            $table->ulid('left_by_actor_id')->nullable();
            $table->ulid('start_request_key')->nullable()->unique();

            $table->timestampTz('returned_at')->nullable();

            $table->index(['holder_actor_id', 'id']);
            $table->index(['is_requested', 'holder_actor_id', 'priority', 'id']);
        });
    }
};
