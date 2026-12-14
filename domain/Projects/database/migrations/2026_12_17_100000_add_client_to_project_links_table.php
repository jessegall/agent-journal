<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Adds to project_links how the linked folder starts the journal; a folder linked before uses the served launcher.
     */
    public function up(): void
    {
        Schema::table('project_links', function (Blueprint $table): void {
            $table->string('client')->default('served');
        });
    }
};
