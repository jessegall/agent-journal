<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What a review of a frozen copy needs: the one review an artifact has open, why none was made, whether a design system
 * goes with it, and the number of each writer.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('artifact_releases', function (Blueprint $table): void {
            $table->ulid('pending_artifact_id')->nullable()->unique();
            $table->string('fault', 24)->nullable();
            $table->boolean('holds_system')->default(false);
            $table->char('private_rules', 64)->nullable();
        });
    }
};
