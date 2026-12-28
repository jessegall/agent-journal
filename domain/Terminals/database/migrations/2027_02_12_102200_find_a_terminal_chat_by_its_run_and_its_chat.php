<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Adds the indexes by which a terminal is found from its run and from its chat.
     */
    public function up(): void
    {
        Schema::table('terminal_chats', static function (Blueprint $table): void {
            $table->index('driver_run_id');
            $table->index('inbox_id');
        });
    }
};
