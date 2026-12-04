<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A watched run carries the name its agent gave it, such as frontend test suite, which its card shows.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('process_runs', function (Blueprint $table): void {
            $table->string('name', 120)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('process_runs', function (Blueprint $table): void {
            $table->dropColumn('name');
        });
    }
};
