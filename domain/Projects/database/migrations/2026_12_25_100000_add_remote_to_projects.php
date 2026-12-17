<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Keeps the address of the Git repository a project was cloned from.
     */
    public function up(): void
    {
        Schema::table('projects', static function (Blueprint $table): void {
            $table->string('remote', 1000)->nullable();
        });
    }

    /**
     * Drops the repository address.
     */
    public function down(): void
    {
        Schema::table('projects', static function (Blueprint $table): void {
            $table->dropColumn('remote');
        });
    }
};
