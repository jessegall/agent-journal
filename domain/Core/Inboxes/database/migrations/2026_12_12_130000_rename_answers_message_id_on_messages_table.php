<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Names the message a message replies to replies_to_message_id.
     */
    public function up(): void
    {
        Schema::table('messages', function (Blueprint $table): void {
            $table->renameColumn('answers_message_id', 'replies_to_message_id');
        });
    }
};
