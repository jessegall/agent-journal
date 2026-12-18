<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Names the column that says whether agents may use Docker in the project as a question.
     */
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table): void {
            $table->renameColumn('docker_allowed', 'is_docker_allowed');
        });
    }
};
