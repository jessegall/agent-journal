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
        Schema::table('chat_marks', static function (Blueprint $table): void {
            $table->index(['inbox_id', 'opened_record'])->online();
        });
    }

    public function down(): void
    {
        Schema::table('chat_marks', static function (Blueprint $table): void {
            $table->dropIndex(['inbox_id', 'opened_record']);
        });
    }
};
