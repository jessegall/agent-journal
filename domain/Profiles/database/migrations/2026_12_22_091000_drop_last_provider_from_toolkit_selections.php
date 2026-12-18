<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Drops the driver a selection last built for: the build follows the profile's driver at each start.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('toolkit_selections', static function (Blueprint $table): void {
            $table->dropColumn('last_provider');
        });
    }

    public function down(): void
    {
        Schema::table('toolkit_selections', static function (Blueprint $table): void {
            $table->string('last_provider', 32)->nullable();
        });
    }
};
