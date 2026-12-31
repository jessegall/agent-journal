<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Whether each version of an artifact has anything to play; empty for one not searched yet.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('artifact_versions', static function (Blueprint $table): void {
            $table->boolean('is_interactive')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('artifact_versions', static function (Blueprint $table): void {
            $table->dropColumn('is_interactive');
        });
    }
};
