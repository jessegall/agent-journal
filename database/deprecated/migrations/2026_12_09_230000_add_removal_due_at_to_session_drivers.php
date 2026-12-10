<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('session_drivers', function (Blueprint $table): void {
            $table->timestampTz('removal_due_at')->nullable();
            $table->unsignedSmallInteger('removal_attempts')->default(0);
            $table->index(['lifecycle', 'removal_due_at']);
        });
    }

    public function down(): void
    {
        Schema::table('session_drivers', function (Blueprint $table): void {
            $table->dropIndex(['lifecycle', 'removal_due_at']);
            $table->dropColumn(['removal_due_at', 'removal_attempts']);
        });
    }
};
