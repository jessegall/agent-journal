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
        // When the host proved that nothing of the session runs any more; an end the journal inferred has none yet.
        Schema::table('agent_sessions', function (Blueprint $table): void {
            $table->timestampTz('exit_confirmed_at')->nullable();
        });

        DB::table('agent_sessions')->whereNotNull('ended_at')->update(['exit_confirmed_at' => DB::raw('ended_at')]);
    }
};
