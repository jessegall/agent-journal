<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('script_editor_bindings', function (Blueprint $table): void {
            $table->renameColumn('profile_key', 'source_key');
        });

        Schema::table('script_test_runs', function (Blueprint $table): void {
            $table->renameColumn('profile_key', 'source_key');
            $table->renameColumn('profile_revision', 'source_revision');
        });
    }

    public function down(): void
    {
        Schema::table('script_test_runs', function (Blueprint $table): void {
            $table->renameColumn('source_key', 'profile_key');
            $table->renameColumn('source_revision', 'profile_revision');
        });

        Schema::table('script_editor_bindings', function (Blueprint $table): void {
            $table->renameColumn('source_key', 'profile_key');
        });
    }
};
