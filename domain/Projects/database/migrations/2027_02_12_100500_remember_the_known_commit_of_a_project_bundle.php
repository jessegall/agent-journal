<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Records a commit the project store already has when requesting a new bundle from the same source.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('project_bundles', static function (Blueprint $table): void {
            $table->string('known_commit', 64)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('project_bundles', static function (Blueprint $table): void {
            $table->dropColumn('known_commit');
        });
    }
};
