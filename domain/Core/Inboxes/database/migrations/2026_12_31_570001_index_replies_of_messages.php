<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Counts the replies to a page of messages without reading every reply once per message.
 */
return new class extends Migration
{
    /**
     * Adds an index that leads with the message replied to.
     */
    public function up(): void
    {
        Schema::table('messages', function (Blueprint $table): void {
            $table->index(['replies_to_message_id', 'actor_id', 'created_at']);
        });
    }
};
