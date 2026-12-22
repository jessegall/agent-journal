<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps the name a browser gave a message, and which version of it was written last, on the message itself, so a message
 * sent again is written once and an older copy that arrives late never undoes a newer one.
 */
return new class extends Migration
{
    /**
     * Adds the key and its version, with one message per writer and key in an inbox.
     */
    public function up(): void
    {
        Schema::table('messages', function (Blueprint $table): void {
            $table->string('send_key', 64)->nullable();
            $table->unsignedInteger('send_revision')->default(0);
        });

        DB::statement('create unique index messages_send_key_unique on messages (inbox_id, actor_id, send_key) where send_key is not null');
    }
};
