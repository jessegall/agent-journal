<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The digest of a linked folder's key, so the journal finds the project a folder's request comes from.
 */
return new class extends Migration
{
    /**
     * Adds the key digest to every link, none for links that wait.
     */
    public function up(): void
    {
        Schema::table('project_links', function (Blueprint $table): void {
            $table->string('key_digest', 64)->nullable()->unique();
        });
    }

    /**
     * Takes the key digest away again.
     */
    public function down(): void
    {
        Schema::table('project_links', function (Blueprint $table): void {
            $table->dropColumn('key_digest');
        });
    }
};
