<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('github_imports', function (Blueprint $table): void {
            $table->json('failure_output')->nullable();
            $table->unsignedSmallInteger('progress_percent')->nullable();
            $table->string('progress_received', 32)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('github_imports', function (Blueprint $table): void {
            $table->dropColumn(['failure_output', 'progress_percent', 'progress_received']);
        });
    }
};
