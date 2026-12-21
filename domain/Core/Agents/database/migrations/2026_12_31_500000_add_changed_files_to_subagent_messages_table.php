<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * How many files a subagent had changed when it wrote its report, in the place of the minutes nothing shows any more.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subagent_messages', static function (Blueprint $table): void {
            $table->unsignedInteger('changed_files')->default(0);
            $table->dropColumn('minutes');
        });
    }

    public function down(): void
    {
        Schema::table('subagent_messages', static function (Blueprint $table): void {
            $table->dropColumn('changed_files');
            $table->unsignedInteger('minutes')->default(0);
        });
    }
};
