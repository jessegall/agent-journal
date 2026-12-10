<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Whether a skill is one every agent must load before it goes on.
 */
return new class extends Migration
{
    /**
     * Adds the required flag to every skill, off for the skills there are.
     */
    public function up(): void
    {
        Schema::table('skills', function (Blueprint $table): void {
            $table->boolean('is_required')->default(false);
        });
    }

    /**
     * Takes the required flag away again.
     */
    public function down(): void
    {
        Schema::table('skills', function (Blueprint $table): void {
            $table->dropColumn('is_required');
        });
    }
};
