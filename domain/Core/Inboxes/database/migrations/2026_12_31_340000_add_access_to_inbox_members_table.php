<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What a member of an inbox may do in it.
 */
return new class extends Migration
{
    /**
     * Adds the access; every member there is takes part.
     */
    public function up(): void
    {
        Schema::table('inbox_members', function (Blueprint $table): void {
            $table->string('access', 16)->default('full');
        });
    }
};
