<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Names the message that replied to a mark reply_message_id.
     */
    public function up(): void
    {
        Schema::table('chat_marks', function (Blueprint $table): void {
            $table->renameColumn('answer_message_id', 'reply_message_id');
        });
    }
};
