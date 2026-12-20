<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Creates the table of what the journal logged.
     */
    public function up(): void
    {
        Schema::create('system_log_entries', function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->string('severity', 16);
            $table->text('message');
            $table->string('source')->nullable();

            $table->text('data')->nullable();
            $table->jsonb('exception')->nullable();

            $table->char('fingerprint', 32)->unique();
            $table->unsignedInteger('times_logged');

            $table->timestampTz('last_logged_at')->index();
            $table->timestampTz('created_at');
        });
    }
};
