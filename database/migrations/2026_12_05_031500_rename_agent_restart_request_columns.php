<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A restart's request times say requested, as its resource does.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agent_restarts', function (Blueprint $table): void {
            $table->renameColumn('asked_at', 'requested_at');
            $table->renameColumn('kill_asked_at', 'kill_requested_at');
        });
    }
};
