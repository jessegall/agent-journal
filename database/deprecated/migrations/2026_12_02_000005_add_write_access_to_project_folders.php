<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('project_folders', function (Blueprint $table) {
            $table->boolean('allows_direct_write')->default(false);
            $table->string('write_diagnostic')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('project_folders', function (Blueprint $table) {
            $table->dropColumn(['allows_direct_write', 'write_diagnostic']);
        });
    }
};
