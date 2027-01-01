<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The one-time codes that open a demo at its own address.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('demo_tickets', static function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('digest', 64)->unique();
            $table->ulid('demo_id');
            $table->unsignedInteger('run_number');
            $table->ulid('actor_id');
            $table->text('session_id');

            $table->string('journal_origin');
            $table->string('door_origin');

            $table->timestampTz('expires_at')->index();
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('demo_tickets');
    }
};
