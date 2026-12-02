<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A turn's prompt is checked when the driver hands it in: the digest of the prompt the turn was decided with, and when
 * the driver's prompt hook brought exactly that prompt back. Turns made before have neither and count as delivered.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('session_turns', function (Blueprint $table) {
            $table->string('prompt_digest', 64)->nullable();
            $table->timestampTz('prompt_accepted_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('session_turns', function (Blueprint $table) {
            $table->dropColumn(['prompt_digest', 'prompt_accepted_at']);
        });
    }
};
