<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Gives each draft the actor that changed it last.
     */
    public function up(): void
    {
        Schema::table('automation_drafts', static function (Blueprint $table): void {
            $table->string('editor_actor_id')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('automation_drafts', static function (Blueprint $table): void {
            $table->dropColumn('editor_actor_id');
        });
    }
};
