<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Keeps the branch a version was fetched from, and what the last look at an extension's repository found.
     */
    public function up(): void
    {
        Schema::table('extension_versions', function (Blueprint $table): void {
            $table->string('followed_branch')->nullable();
        });

        Schema::table('extensions', function (Blueprint $table): void {
            $table->string('newest_commit', 40)->nullable();
            $table->string('newest_version')->nullable();
            $table->timestampTz('newest_looked_at')->nullable();
            $table->timestampTz('newest_tried_at')->nullable();
            $table->boolean('newest_unreachable')->default(false);
        });
    }
};
