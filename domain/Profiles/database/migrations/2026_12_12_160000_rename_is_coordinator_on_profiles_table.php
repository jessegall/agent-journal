<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Names the profile a new chat talks to first is_main_agent.
     */
    public function up(): void
    {
        Schema::table('profiles', function (Blueprint $table): void {
            $table->renameColumn('is_coordinator', 'is_main_agent');
        });
    }
};
