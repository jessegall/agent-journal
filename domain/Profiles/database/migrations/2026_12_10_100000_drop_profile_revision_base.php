<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A profile starts from the journal's defaults, so a revision names no base.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('profile_revisions', function (Blueprint $table): void {
            $table->dropColumn('base');
        });
    }
};
