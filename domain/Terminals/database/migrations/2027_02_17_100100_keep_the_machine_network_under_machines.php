<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const string BEFORE = 'terminals.machine_network';

    private const string AFTER = 'machines.network';

    /**
     * Keeps the network choice for machines under the name of their domain.
     */
    public function up(): void
    {
        DB::table('setting_values')->where('key', self::BEFORE)->update(['key' => self::AFTER]);
    }

    /**
     * Gives the choice back to the release before.
     */
    public function down(): void
    {
        DB::table('setting_values')->where('key', self::AFTER)->update(['key' => self::BEFORE]);
    }
};
