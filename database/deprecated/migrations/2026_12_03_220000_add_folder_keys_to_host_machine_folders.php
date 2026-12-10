<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A folder linked from a host machine keeps the keyed digest of the folder key its host made, which its stub and
 * launcher sign in with; the report carries it until the owner confirms.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('project_export_attempts', function (Blueprint $table): void {
            $table->string('folder_key_digest', 64)->nullable();
        });

        Schema::table('host_machine_folders', function (Blueprint $table): void {
            $table->string('key_digest', 64)->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('host_machine_folders', function (Blueprint $table): void {
            $table->dropColumn('key_digest');
        });

        Schema::table('project_export_attempts', function (Blueprint $table): void {
            $table->dropColumn('folder_key_digest');
        });
    }
};
