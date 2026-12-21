<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Keeps the search results the chat can show after the run has gone.
     */
    public function up(): void
    {
        Schema::table('chat_marks', static function (Blueprint $table): void {
            $table->jsonb('search')->nullable();
        });
    }
};
