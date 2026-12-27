<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Fills in the status of a new plugin by itself, as the journal reads and writes it no more.
     */
    public function up(): void
    {
        Schema::table('plugins', static function (Blueprint $table): void {
            $table->string('status', 16)->default('installed')->change();
        });
    }

    /**
     * Requires a status with each new plugin again.
     */
    public function down(): void
    {
        Schema::table('plugins', static function (Blueprint $table): void {
            $table->string('status', 16)->default(null)->change();
        });
    }
};
