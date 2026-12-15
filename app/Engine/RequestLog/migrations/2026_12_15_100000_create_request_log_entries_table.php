<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Creates the table of the requests the journal served.
     */
    public function up(): void
    {
        Schema::create('request_log_entries', function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->string('method', 8);
            $table->string('path', 512);

            $table->unsignedSmallInteger('status');
            $table->unsignedInteger('duration_ms');

            $table->timestampTz('created_at');
        });
    }
};
