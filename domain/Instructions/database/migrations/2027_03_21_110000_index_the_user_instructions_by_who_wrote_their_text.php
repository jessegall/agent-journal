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
        Schema::table('user_instructions', static function (Blueprint $table): void {
            $table->index('text_actor_id')->online();
        });
    }

    public function down(): void
    {
        Schema::table('user_instructions', static function (Blueprint $table): void {
            $table->dropIndex(['text_actor_id']);
        });
    }
};
