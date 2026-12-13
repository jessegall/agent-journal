<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Gives each scratch volume the format of the journal version that made it.
     */
    public function up(): void
    {
        Schema::table('scratch_volumes', function (Blueprint $table): void {
            $table->integer('format')->default(1);
        });
    }
};
