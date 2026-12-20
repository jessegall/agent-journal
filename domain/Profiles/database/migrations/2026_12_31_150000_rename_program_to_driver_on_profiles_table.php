<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Renames the column that says which driver an agent of the profile runs on.
     */
    public function up(): void
    {
        Schema::table('profiles', static function (Blueprint $table): void {
            $table->renameColumn('program', 'driver');
        });
    }
};
