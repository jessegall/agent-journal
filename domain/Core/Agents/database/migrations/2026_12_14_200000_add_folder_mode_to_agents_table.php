<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Gives an agent the folder it chose to work in on its project: the project folder or a separate copy.
     */
    public function up(): void
    {
        Schema::table('agents', function (Blueprint $table): void {
            $table->string('folder_mode', 16)->default('project-folder');
        });
    }
};
