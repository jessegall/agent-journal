<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Names where a process stands status.
     */
    public function up(): void
    {
        Schema::table('processes', function (Blueprint $table): void {
            $table->renameColumn('state', 'status');
        });
    }
};
