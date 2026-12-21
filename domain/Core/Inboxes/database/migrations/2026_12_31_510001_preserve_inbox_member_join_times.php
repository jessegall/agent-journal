<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Preserves the order of memberships that begin in the same second.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inbox_members', function (Blueprint $table): void {
            $table->timestampTz('created_at', 6)->change();
        });
    }
};
