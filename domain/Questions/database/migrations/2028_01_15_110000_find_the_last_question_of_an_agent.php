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
        Schema::table('questions', static function (Blueprint $table): void {
            $table->index(['actor_id', 'number'])->online();
        });
    }

    public function down(): void
    {
        Schema::table('questions', static function (Blueprint $table): void {
            $table->dropIndex(['actor_id', 'number']);
        });
    }
};
