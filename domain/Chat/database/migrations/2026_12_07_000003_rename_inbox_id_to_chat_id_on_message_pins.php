<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A pin belongs to a chat, so its column names the chat.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('message_pins', function (Blueprint $table): void {
            $table->renameColumn('inbox_id', 'chat_id');
        });
    }
};
