<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('profile_drafts', function (Blueprint $table): void {
            $table->json('settings_draft')->nullable();
            $table->unsignedBigInteger('settings_version')->default(0);
            $table->unsignedInteger('base_active_revision')->nullable();
        });

        Schema::table('profile_revisions', function (Blueprint $table): void {
            $table->json('driver_defaults')->nullable();
            $table->string('label')->nullable();
            $table->text('description')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('profile_revisions', fn (Blueprint $table) => $table->dropColumn([
            'driver_defaults',
            'label',
            'description',
        ]));

        Schema::table('profile_drafts', fn (Blueprint $table) => $table->dropColumn([
            'settings_draft',
            'settings_version',
            'base_active_revision',
        ]));
    }
};
