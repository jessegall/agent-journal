<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A script source's editor bindings are found by an index that leads with the source.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('script_editor_bindings', function (Blueprint $table): void {
            $table->index('source_key');
        });
    }
};
