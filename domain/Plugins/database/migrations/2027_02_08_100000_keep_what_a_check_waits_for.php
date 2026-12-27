<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * What a check of a linked folder could wait for, which stood under the reason it failed for.
     *
     * @var list<string>
     */
    private const array WAITS = ['no-machine', 'files-requested'];

    /**
     * Keeps what a check waits for apart from why it failed. A queued check goes on waiting for the same; one that ended
     * while it waited never failed for it.
     */
    public function up(): void
    {
        Schema::table('plugin_check_runs', static function (Blueprint $table): void {
            $table->string('waits_for', 32)->nullable();
        });

        DB::table('plugin_check_runs')->where('state', 'queued')->whereIn('reason', self::WAITS)
            ->update(['waits_for' => DB::raw('reason')]);

        DB::table('plugin_check_runs')->whereIn('reason', self::WAITS)->update(['reason' => null]);
    }

    /**
     * Puts what a queued check waits for back under its reason.
     */
    public function down(): void
    {
        DB::table('plugin_check_runs')->whereNotNull('waits_for')->update(['reason' => DB::raw('waits_for')]);

        Schema::table('plugin_check_runs', static function (Blueprint $table): void {
            $table->dropColumn('waits_for');
        });
    }
};
