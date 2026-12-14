<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A terminal chat's version, which goes up each time another terminal takes it up, and the continuation a terminal asks
 * for: the code it shows, the digest of the secret it asks with, its machine, until when it waits, and whether the owner
 * allowed it.
 */
return new class extends Migration
{
    /**
     * Adds the version and the continuation to the terminal chats.
     */
    public function up(): void
    {
        Schema::table('terminal_chats', function (Blueprint $table): void {
            $table->unsignedInteger('version')->default(1);

            $table->string('continue_code')->nullable()->unique();

            $table->string('continue_secret_digest')->nullable();

            $table->string('continue_machine')->nullable();

            $table->timestampTz('continue_until')->nullable();

            $table->boolean('is_continue_allowed')->default(false);
        });
    }
};
