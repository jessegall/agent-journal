<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What a check found that the check before it did not, and how many findings of that one are gone. Checks that ended
 * before have no identities to compare, so they show neither.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plugin_findings', static function (Blueprint $table): void {
            // One digest over the rule, the file, the text and which of equal ones it is, never the line number.
            $table->string('identity', 64)->nullable();
            $table->boolean('is_new')->nullable();

            $table->index(['run_id', 'identity']);
        });

        Schema::table('plugin_check_runs', static function (Blueprint $table): void {
            // One digest over the files and the rules a whole check read; none for a check of a part of them.
            $table->string('scope', 64)->nullable();
            $table->json('gone')->nullable();
        });
    }
};
