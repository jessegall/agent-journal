<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Creates the table of when each actor last gave a sign and whether it counts as online.
     */
    public function up(): void
    {
        Schema::create('actor_presences', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('actor_id', 64)->unique();
            $table->timestampTz('last_sign_at');
            $table->boolean('is_online');
            $table->timestampsTz();
        });
    }
};
