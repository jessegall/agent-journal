<?php

declare(strict_types=1);

use App\Engine\Updates\Attributes\RunsBesideOldVersion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps what became of each menu of a program that the journal did not know, once for the whole journal.
 */
return new #[RunsBesideOldVersion('It makes a new table that only the new version uses.')] class extends Migration
{
    public function up(): void
    {
        Schema::create('terminal_menus', static function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('program', 32);
            $table->char('name', 64);
            $table->json('lines');
            $table->boolean('has_whole_question');
            $table->string('state', 16);
            $table->unsignedSmallInteger('chosen_line')->nullable();
            $table->timestampTz('asked_at');
            $table->timestampsTz();

            $table->unique(['program', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('terminal_menus');
    }
};
