<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Makes a batch's cause unique per agent, so two agents given the same message each keep a delivery, and indexes the
     * messages a delivery holds for the overlap reads.
     */
    public function up(): void
    {
        Schema::table('turn_deliveries', static function (Blueprint $table): void {
            $table->dropUnique(['cause_key']);

            $table->unique(['actor_id', 'cause_key']);
        });

        DB::statement('create index turn_deliveries_message_ids_gin on turn_deliveries using gin (message_ids)');
    }

    /**
     * Makes the cause unique across agents again.
     */
    public function down(): void
    {
        DB::statement('drop index if exists turn_deliveries_message_ids_gin');

        Schema::table('turn_deliveries', static function (Blueprint $table): void {
            $table->dropUnique(['actor_id', 'cause_key']);

            $table->unique(['cause_key']);
        });
    }
};
