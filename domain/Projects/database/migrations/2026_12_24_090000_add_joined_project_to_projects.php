<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Lets a project made for a link join the project that already holds the folder the link reported.
     */
    public function up(): void
    {
        Schema::table('projects', static function (Blueprint $table): void {
            $table->string('joined_project_id', 26)->nullable();
        });
    }

    /**
     * Drops the joined project.
     */
    public function down(): void
    {
        Schema::table('projects', static function (Blueprint $table): void {
            $table->dropColumn('joined_project_id');
        });
    }
};
