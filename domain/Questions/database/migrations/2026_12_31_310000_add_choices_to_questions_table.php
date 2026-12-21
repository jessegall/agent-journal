<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The choices an agent offers with its question, and whether more than one may be chosen.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('questions', static function (Blueprint $table): void {
            $table->jsonb('choices')->default('[]');
            $table->boolean('takes_several')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('questions', static function (Blueprint $table): void {
            $table->dropColumn(['choices', 'takes_several']);
        });
    }
};
