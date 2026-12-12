<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Gives a profile a part of the journal brings for itself the key it is found by.
 */
return new class extends Migration
{
    /**
     * Adds the key, none for the profiles users choose from.
     */
    public function up(): void
    {
        Schema::table('profiles', function (Blueprint $table): void {
            $table->string('key', 120)->nullable()->unique();
        });
    }
};
