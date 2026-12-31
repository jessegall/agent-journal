<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The second version of the example extension: a note has a name in place of a title, and a mark.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('test_extension_notes', function (Blueprint $table): void {
            $table->renameColumn('title', 'name');
            $table->boolean('is_marked')->default(false);
        });
    }
};
