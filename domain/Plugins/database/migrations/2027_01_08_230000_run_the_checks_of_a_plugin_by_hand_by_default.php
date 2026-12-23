<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Runs the checks of a plugin newly chosen for a project by hand only. A choice already made stays.
     */
    public function up(): void
    {
        Schema::table('project_plugins', function (Blueprint $table): void {
            $table->string('check_runs', 16)->default('manual')->change();
        });
    }
};
