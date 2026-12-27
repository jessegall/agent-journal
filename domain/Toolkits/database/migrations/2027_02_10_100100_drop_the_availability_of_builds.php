<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Drops the availability of a build, which follows from its published attempt.
     */
    public function up(): void
    {
        Schema::table('toolkit_builds', static function (Blueprint $table): void {
            $table->dropColumn('availability');
        });
    }

    /**
     * Gives every build the availability it is made with again.
     */
    public function down(): void
    {
        Schema::table('toolkit_builds', static function (Blueprint $table): void {
            $table->string('availability', 16)->default('absent');
        });
    }
};
