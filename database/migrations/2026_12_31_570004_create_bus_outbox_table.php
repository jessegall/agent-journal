<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps the messages a command collected until they are sent, written in the command's own transaction, so a crash
 * between its commit and their sending loses none of them.
 */
return new class extends Migration
{
    /**
     * Creates the table of messages still to be sent.
     */
    public function up(): void
    {
        Schema::create('bus_outbox', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->text('message');
            $table->timestamp('created_at')->index();
        });
    }
};
