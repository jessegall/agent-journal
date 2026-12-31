<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('terminal_chats', static function (Blueprint $table): void {
            $table->string('start_stopped_since', 40)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('terminal_chats', static function (Blueprint $table): void {
            $table->dropColumn('start_stopped_since');
        });
    }
};
