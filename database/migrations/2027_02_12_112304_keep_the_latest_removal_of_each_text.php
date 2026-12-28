<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps only the latest removal for each text key.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            delete from removed_texts
            where id not in (
                select distinct on (key) id from removed_texts order by key, id desc
            )
            SQL);

        Schema::table('removed_texts', static function (Blueprint $table): void {
            $table->unique('key');
        });
    }

    public function down(): void
    {
        Schema::table('removed_texts', static function (Blueprint $table): void {
            $table->dropUnique(['key']);
        });
    }
};
