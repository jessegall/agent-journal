<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('machine_agents', static function (Blueprint $table): void {
            $table->index('terminal_chat_id');
        });
    }

    public function down(): void
    {
        Schema::table('machine_agents', static function (Blueprint $table): void {
            $table->dropIndex(['terminal_chat_id']);
        });
    }
};
