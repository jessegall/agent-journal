<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A dock entry belongs to its chat and to no project.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dock_entries', function (Blueprint $table): void {
            $table->dropColumn('project_id');
        });
    }
};
