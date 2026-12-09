<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A chat's process cards and pins, and a message's pins, are found by indexes that lead with them.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('process_cards', function (Blueprint $table): void {
            $table->index('inbox_id');
        });

        Schema::table('message_pins', function (Blueprint $table): void {
            $table->index('chat_id');
            $table->index('message_id');
        });
    }
};
