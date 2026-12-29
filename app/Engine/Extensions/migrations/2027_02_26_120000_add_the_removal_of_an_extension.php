<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Adds the yes to taking an extension away: who gave it, when it was used, and what goes with it.
     */
    public function up(): void
    {
        Schema::table('extensions', function (Blueprint $table): void {
            $table->ulid('removal_approved_by_actor_id')->nullable();

            $table->timestampTz('removal_approved_at')->nullable();
            $table->timestampTz('removal_used_at')->nullable();

            $table->boolean('removal_deletes_data')->default(false);
            $table->boolean('removal_backs_up')->default(true);
        });
    }
};
