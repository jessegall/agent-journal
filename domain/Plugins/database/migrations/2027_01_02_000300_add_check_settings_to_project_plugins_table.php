<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Adds the file patterns a project narrows its plugin's checks to, empty for all the release allows, and when its
     * checks run: by hand only, or also after an agent's edits. A choice made before checks after edits everywhere.
     */
    public function up(): void
    {
        Schema::table('project_plugins', function (Blueprint $table): void {
            $table->json('eligible_paths')->nullable();
            $table->string('check_runs', 16)->default('after_edits');
        });

        DB::table('project_plugins')->update(['eligible_paths' => '[]']);

        Schema::table('project_plugins', function (Blueprint $table): void {
            $table->json('eligible_paths')->nullable(false)->change();
        });
    }
};
