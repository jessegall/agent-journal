<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps the group at the service a project is published to; none for one in the user's own space.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('repository_publications', static function (Blueprint $table): void {
            $table->string('group')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('repository_publications', static function (Blueprint $table): void {
            $table->dropColumn('group');
        });
    }
};
