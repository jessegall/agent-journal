<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Keeps of each chat whether its agent is told that its copy of the project is behind.
     */
    public function up(): void
    {
        Schema::table('chat_settings', static function (Blueprint $table): void {
            $table->boolean('notifies_when_behind')->default(true);
        });
    }
};
