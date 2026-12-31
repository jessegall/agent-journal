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
            $table->string('machine_mark', 64)->nullable();
            $table->boolean('works_without_terminal')->default(true);
            $table->boolean('runs_without_terminal')->default(false);
            $table->timestampTz('start_wanted_since')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('terminal_chats', static function (Blueprint $table): void {
            $table->dropColumn(['machine_mark', 'works_without_terminal', 'runs_without_terminal', 'start_wanted_since']);
        });
    }
};
