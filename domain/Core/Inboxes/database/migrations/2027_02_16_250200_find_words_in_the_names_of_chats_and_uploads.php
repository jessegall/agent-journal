<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Finds the chats and uploads whose name holds some words without reading every name.
     */
    public function up(): void
    {
        Schema::table('inboxes', static function (Blueprint $table): void {
            $table->rawIndex('label gin_trgm_ops', 'inboxes_label_words_index')->algorithm('gin');
        });

        Schema::table('uploads', static function (Blueprint $table): void {
            $table->rawIndex('name gin_trgm_ops', 'uploads_name_words_index')->algorithm('gin');
        });
    }
};
