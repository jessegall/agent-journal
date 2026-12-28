<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Drops how far an import came and its note: the project of the import keeps both. The release before still writes
 * them, so this runs only once that release is installed.
 */
return new class extends Migration
{
    /**
     * Drops the status and the note of an import, which the work of its project keeps.
     */
    public function up(): void
    {
        Schema::table('repository_imports', static function (Blueprint $table): void {
            $table->dropColumn(['status', 'note']);
        });
    }

    /**
     * Gives every import back a status, waiting until it is set, and a note that is missing.
     */
    public function down(): void
    {
        Schema::table('repository_imports', static function (Blueprint $table): void {
            $table->string('status', 16)->default('waiting');
            $table->text('note')->nullable();
        });
    }
};
