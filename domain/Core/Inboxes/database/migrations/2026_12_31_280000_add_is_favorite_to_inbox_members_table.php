<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Whether the inbox is one of the member's favorites; none is until the member makes it one.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inbox_members', function (Blueprint $table): void {
            $table->boolean('is_favorite')->default(false);
        });
    }
};
