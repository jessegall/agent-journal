<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Keeps the files a machine left alone because they changed there since the preview.
     */
    public function up(): void
    {
        Schema::table('project_transfers', function (Blueprint $table): void {
            $table->jsonb('left_paths')->default('[]');
        });
    }
};
