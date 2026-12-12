<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Names a file change's lines entries.
     */
    public function up(): void
    {
        Schema::table('driver_run_file_changes', function (Blueprint $table): void {
            $table->renameColumn('items', 'entries');
        });
    }
};
