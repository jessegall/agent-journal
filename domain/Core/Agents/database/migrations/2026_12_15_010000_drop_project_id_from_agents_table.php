<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Takes the project off the agents: the Projects domain keeps where an agent works.
     */
    public function up(): void
    {
        Schema::table('agents', function (Blueprint $table): void {
            $table->dropColumn('project_id');
        });
    }
};
