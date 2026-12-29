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
            $table->boolean('ends_with_report')->default(false);
        });

        DB::table('terminal_chats')->whereNotNull('parent_actor_id')->update(['ends_with_report' => true]);
    }

    public function down(): void
    {
        Schema::table('terminal_chats', function (Blueprint $table): void {
            $table->dropColumn('ends_with_report');
        });
    }
};
