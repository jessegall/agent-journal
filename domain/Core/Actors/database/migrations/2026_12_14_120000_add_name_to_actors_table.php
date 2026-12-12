<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Gives every actor the name people read, kept by the domain that names it.
     */
    public function up(): void
    {
        Schema::table('actors', function (Blueprint $table): void {
            $table->string('name', 120)->default('');
        });
    }
};
