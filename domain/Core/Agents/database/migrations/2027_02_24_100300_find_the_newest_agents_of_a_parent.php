<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Finds the newest agents of one parent, without reading those of every other parent.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agents', static function (Blueprint $table): void {
            $table->index(['parent_id', 'id']);
        });
    }
};
