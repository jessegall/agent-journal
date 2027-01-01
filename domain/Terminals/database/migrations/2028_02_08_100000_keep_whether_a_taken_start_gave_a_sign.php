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
            $table->boolean('awaits_first_sign')->default(false);
            $table->unsignedSmallInteger('lost_starts')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('terminal_chats', static function (Blueprint $table): void {
            $table->dropColumn(['awaits_first_sign', 'lost_starts']);
        });
    }
};
