<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ends the key of each folder that still ran the launcher the journal served, which is gone, and drops the column that
     * told them apart; such a folder starts again after its link line from the project page is run once more.
     */
    public function up(): void
    {
        DB::table('project_links')->where('client', 'served')->update(['key_digest' => null]);

        Schema::table('project_links', function (Blueprint $table): void {
            $table->dropColumn('client');
        });
    }
};
