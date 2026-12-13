<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The tool call a chat mark shows, so a shell call's mark can show how long each of its segments ran.
 */
return new class extends Migration
{
    /**
     * Adds the message that holds a question's answer to chat marks.
     */
    public function up(): void
    {
        Schema::table('chat_marks', function (Blueprint $table): void {
            $table->string('answer_message_id', 26)->nullable();
        });
    }
};
