<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Adds to project_transfers whether the sent files go into a separate copy instead of the project's own files.
     */
    public function up(): void
    {
        Schema::table('project_transfers', function (Blueprint $table): void {
            $table->boolean('is_separate_copy')->default(false);
        });
    }
};
