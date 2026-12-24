<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Keeps with each request whether a page or a program made it. The requests from before count for a page, which
     * holds for the few minutes a reading of the health page looks back.
     */
    public function up(): void
    {
        Schema::table('request_log_entries', function (Blueprint $table): void {
            $table->string('type', 16)->default('page');
        });
    }

    /**
     * Takes the column away.
     */
    public function down(): void
    {
        Schema::table('request_log_entries', function (Blueprint $table): void {
            $table->dropColumn('type');
        });
    }
};
