<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A dock entry belongs to a chat, so its column names the chat.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dock_entries', function (Blueprint $table): void {
            $table->renameColumn('inbox_id', 'chat_id');
        });
    }
};
