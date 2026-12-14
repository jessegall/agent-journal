<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The compiled script of each revision, made when the revision is saved.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('script_revisions', function (Blueprint $table): void {
            $table->jsonb('compiled')->nullable();
        });
    }
};
