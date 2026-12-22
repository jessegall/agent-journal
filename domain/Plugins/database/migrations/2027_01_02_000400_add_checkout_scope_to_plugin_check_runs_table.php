<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Adds whether a run checked a checkout its agent shares with its native subagents, which says nothing of who made
     * which edit, or one only its agent works in. A run made before checked its agent's own checkout.
     */
    public function up(): void
    {
        Schema::table('plugin_check_runs', function (Blueprint $table): void {
            $table->string('checkout_scope', 16)->default('own');
        });
    }
};
