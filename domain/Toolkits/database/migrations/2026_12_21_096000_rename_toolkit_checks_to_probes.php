<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Names what a build runs to test each program a probe, in its table and its key column.
     */
    public function up(): void
    {
        Schema::rename('toolkit_checks', 'toolkit_probes');

        Schema::table('toolkit_probes', static function (Blueprint $table): void {
            $table->renameColumn('check_key', 'probe_key');
        });
    }
};
