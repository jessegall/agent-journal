<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Adds the model and the effort the journal typed last in the driver of a terminal, until the driver runs on them.
     */
    public function up(): void
    {
        Schema::table('terminal_chats', static function (Blueprint $table): void {
            $table->string('typed_model')->nullable();
            $table->string('typed_effort')->nullable();
        });
    }
};
