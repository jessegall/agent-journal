<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('terminal_chats', function (Blueprint $table): void {
            $table->boolean('has_terminal_window')->default(true);
        });

        $machineChats = DB::table('machine_agents')->select('terminal_chat_id');

        DB::table('terminal_chats')->whereNotNull('parent_actor_id')->orWhereIn('id', $machineChats)->update([
            'has_terminal_window' => false,
        ]);
    }

    public function down(): void
    {
        Schema::table('terminal_chats', function (Blueprint $table): void {
            $table->dropColumn('has_terminal_window');
        });
    }
};
