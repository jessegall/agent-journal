<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Delegated jobs replaced the dispatch decisions, so their table goes once it is empty. An installation that still
 * holds decisions keeps the table until its owner exported them; a later run of this step then drops it.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('agent_dispatch_requests') && DB::table('agent_dispatch_requests')->doesntExist()) {
            Schema::drop('agent_dispatch_requests');
        }
    }

    /**
     * The retired table is not made again: its decisions were exported or there were none.
     */
    public function down(): void {}
};
