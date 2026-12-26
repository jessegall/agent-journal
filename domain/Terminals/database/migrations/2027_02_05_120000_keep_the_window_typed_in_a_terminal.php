<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Adds the window the journal typed last in the driver of a terminal, until the driver compacts at it.
     */
    public function up(): void
    {
        Schema::table('terminal_chats', static function (Blueprint $table): void {
            $table->unsignedInteger('typed_compact_window')->nullable();
        });
    }
};
