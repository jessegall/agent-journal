<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Renames the column that says how a folder's own Docker stands from state to status.
     */
    public function up(): void
    {
        Schema::table('project_docker_stores', function (Blueprint $table): void {
            $table->renameColumn('state', 'status');
        });
    }
};
