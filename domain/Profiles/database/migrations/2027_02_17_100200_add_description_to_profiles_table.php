<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Adds the line that says people what a profile is for.
     */
    public function up(): void
    {
        Schema::table('profiles', static function (Blueprint $table): void {
            $table->text('description')->nullable();
        });
    }
};
