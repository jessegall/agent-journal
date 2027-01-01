<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        Schema::table('uploads', static function (Blueprint $table): void {
            $table->timestampTz('expires_at')->nullable();
        });

        Schema::table('uploads', static function (Blueprint $table): void {
            $table->index('expires_at')->online();
        });
    }

    public function down(): void
    {
        Schema::table('uploads', static function (Blueprint $table): void {
            $table->dropColumn('expires_at');
        });
    }
};
