<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Finds the messages that hold some words without reading the text of every one.
     */
    public function up(): void
    {
        Schema::table('messages', static function (Blueprint $table): void {
            $table->rawIndex('body gin_trgm_ops', 'messages_body_words_index')->algorithm('gin');
        });
    }
};
