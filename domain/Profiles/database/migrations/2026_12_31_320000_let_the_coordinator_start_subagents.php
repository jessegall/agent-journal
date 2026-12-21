<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Lets the main agent the journal ships start subagents, as its brief tells it to; one whose access was set is left alone.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('profiles')
            ->where('is_main_agent', true)
            ->whereRaw("access::text in ('{}', '[]')")
            ->update(['access' => json_encode([
                'canDispatchSubagents' => true,
                'canDispatchNativeSubagents' => true,
            ])]);
    }

    public function down(): void
    {
        // The access from before cannot be told from one a user gave.
    }
};
