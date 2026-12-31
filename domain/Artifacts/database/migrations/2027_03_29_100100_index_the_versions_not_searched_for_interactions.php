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
        Schema::table('artifact_versions', static function (Blueprint $table): void {
            $table->index(['is_interactive', 'id'])->online();
        });
    }

    public function down(): void
    {
        Schema::table('artifact_versions', static function (Blueprint $table): void {
            $table->dropIndex(['is_interactive', 'id']);
        });
    }
};
