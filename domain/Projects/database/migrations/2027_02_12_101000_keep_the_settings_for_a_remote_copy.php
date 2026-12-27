<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps project copy settings and the exact choices made for each transfer.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', static function (Blueprint $table): void {
            $table->text('prepare_command')->nullable();
            $table->jsonb('also_send')->default('[]');
        });

        Schema::table('project_bundles', static function (Blueprint $table): void {
            $table->text('prepare_command')->nullable();
            $table->jsonb('private_paths')->default('[]');
            $table->ulid('extras_bundle_id')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('project_bundles', static function (Blueprint $table): void {
            $table->dropColumn(['prepare_command', 'private_paths', 'extras_bundle_id']);
        });

        Schema::table('projects', static function (Blueprint $table): void {
            $table->dropColumn(['prepare_command', 'also_send']);
        });
    }
};
