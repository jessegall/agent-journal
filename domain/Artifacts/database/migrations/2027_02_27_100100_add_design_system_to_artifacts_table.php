<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The version of the design system an artifact was made with.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('artifacts', function (Blueprint $table): void {
            $table->foreignUlid('system_artifact_id')->nullable()->constrained('artifacts')->nullOnDelete();
            $table->unsignedInteger('system_version')->nullable();

            $table->index(['system_artifact_id', 'system_version']);
        });
    }
};
