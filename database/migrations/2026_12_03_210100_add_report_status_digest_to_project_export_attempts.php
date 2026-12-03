<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('project_export_attempts', function (Blueprint $table): void {
            $table->string('report_status_digest', 64)->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('project_export_attempts', function (Blueprint $table): void {
            $table->dropColumn('report_status_digest');
        });
    }
};
