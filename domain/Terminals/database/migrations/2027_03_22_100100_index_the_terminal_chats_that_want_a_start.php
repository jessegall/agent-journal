<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        Schema::table('terminal_chats', static function (Blueprint $table): void {
            $table->index(['machine_mark', 'owner_id', 'start_wanted_since'])->online();
        });
    }

    public function down(): void
    {
        Schema::table('terminal_chats', static function (Blueprint $table): void {
            $table->dropIndex(['machine_mark', 'owner_id', 'start_wanted_since']);
        });
    }
};
