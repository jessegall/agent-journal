<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Whether a member keeps its tab of the inbox first among its tabs; no tab is pinned until the member pins it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inbox_members', function (Blueprint $table): void {
            $table->boolean('is_pinned')->default(false);
        });
    }
};
