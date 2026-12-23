<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Puts each subagent that the program of another agent started itself on the driver that says so. They stood on the
     * driver of the agent that started them.
     */
    public function up(): void
    {
        foreach (['claude', 'codex'] as $provider) {
            DB::table('agents')
                ->where('subagent_type', 'native')
                ->where('driver', 'like', "{$provider}.%")
                ->update(['driver' => "{$provider}.native"]);
        }
    }
};
