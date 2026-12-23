<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Adds whether the agent of a terminal chat works in a copy of the project's folder. Of the chats made before, only
     * those of subagents with a branch of their own are known to.
     */
    public function up(): void
    {
        Schema::table('terminal_chats', function (Blueprint $table): void {
            $table->boolean('is_in_copy')->default(false);
        });

        DB::table('terminal_chats')->whereNotNull('copy_branch')->update(['is_in_copy' => true]);
    }
};
