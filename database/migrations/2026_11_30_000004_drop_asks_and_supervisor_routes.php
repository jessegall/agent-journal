<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Agents have an inbox and nothing else: no asks, and no supervisor a profile routes them to.
        Schema::dropIfExists('ask_levels');
        Schema::dropIfExists('asks');
        Schema::dropIfExists('ask_requesters');
        Schema::dropIfExists('supervisor_changes');
        Schema::dropIfExists('supervisor_links');
        Schema::table('profile_revisions', function (Blueprint $table): void {
            $table->dropColumn('supervisor');
        });
    }
};
