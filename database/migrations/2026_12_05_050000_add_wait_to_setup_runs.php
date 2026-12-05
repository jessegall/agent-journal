<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A run of a setup keeps the one request it waits on, such as the folder report its one-time command asked for.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('setup_runs', function (Blueprint $table): void {
            $table->ulid('wait_id')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('setup_runs', function (Blueprint $table): void {
            $table->dropColumn('wait_id');
        });
    }
};
