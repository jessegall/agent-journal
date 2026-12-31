<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Adds when a linked machine last said it has no program to run.
     */
    public function up(): void
    {
        Schema::table('project_links', static function (Blueprint $table): void {
            $table->timestamp('programs_missing_at')->nullable();
        });
    }
};
