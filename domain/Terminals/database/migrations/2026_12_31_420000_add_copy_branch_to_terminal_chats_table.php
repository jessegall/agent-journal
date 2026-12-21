<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The branch of the copy of the project a subagent that may change files works in.
 */
return new class extends Migration
{
    /**
     * Adds the branch.
     */
    public function up(): void
    {
        Schema::table('terminal_chats', function (Blueprint $table): void {
            $table->string('copy_branch', 100)->nullable();
        });
    }
};
