<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Adds the digest of the files an agent would get now, so a page counts the agents that are behind without gathering
     * their files.
     */
    public function up(): void
    {
        Schema::table('agent_publications', function (Blueprint $table): void {
            $table->text('current_digest')->nullable();
        });
    }
};
