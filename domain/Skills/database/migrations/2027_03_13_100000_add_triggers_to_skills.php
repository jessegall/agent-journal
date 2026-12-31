<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A skill keeps the conditions that say when to read it, with a version of their own, apart from its text.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('skills', function (Blueprint $table): void {
            $table->jsonb('triggers')->default('[]');
            $table->integer('trigger_version')->default(1);
        });
    }

    public function down(): void
    {
        Schema::table('skills', function (Blueprint $table): void {
            $table->dropColumn(['triggers', 'trigger_version']);
        });
    }
};
