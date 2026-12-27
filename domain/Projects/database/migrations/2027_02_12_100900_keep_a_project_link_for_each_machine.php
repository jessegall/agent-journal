<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Allows every machine to hold its own folder and key for a project.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('project_links', static function (Blueprint $table): void {
            $table->dropUnique(['project_id']);
            $table->unique(['project_id', 'machine']);
            $table->index('key_digest');
        });
    }

    public function down(): void
    {
        Schema::table('project_links', static function (Blueprint $table): void {
            $table->unique('project_id');
            $table->dropUnique(['project_id', 'machine']);
            $table->dropIndex(['key_digest']);
        });
    }
};
