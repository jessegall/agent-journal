<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A receipt names its run without a foreign key. With one, each answer to a hook asks for a share of the row of the run,
 * and waits while the hook before it is recorded there. A receipt goes a day after it was made, whether its run is there
 * or not.
 */
return new class extends Migration
{
    /**
     * Drops the key.
     */
    public function up(): void
    {
        Schema::table('hook_receipts', static function (Blueprint $table): void {
            $table->dropForeign(['run_id']);
        });
    }

    /**
     * Makes the key again, without the receipts whose run is gone.
     */
    public function down(): void
    {
        DB::table('hook_receipts')->whereNotIn('run_id', DB::table('driver_runs')->select('id'))->delete();

        Schema::table('hook_receipts', static function (Blueprint $table): void {
            $table->foreign('run_id')->references('id')->on('driver_runs')->cascadeOnDelete();
        });
    }
};
