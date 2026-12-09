<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shares', function (Blueprint $table): void {
            $table->timestampTz('approved_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('shares', function (Blueprint $table): void {
            $table->dropColumn('approved_at');
        });
    }
};
