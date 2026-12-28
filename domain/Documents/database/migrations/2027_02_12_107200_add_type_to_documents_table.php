<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Gives every document its type: all there are now are documents, and a report of an agent is one of another type.
     */
    public function up(): void
    {
        Schema::table('documents', static function (Blueprint $table): void {
            $table->string('type')->default('document');
            $table->index(['type', 'actor_id']);
        });
    }

    /**
     * Takes the type away.
     */
    public function down(): void
    {
        Schema::table('documents', static function (Blueprint $table): void {
            $table->dropIndex(['type', 'actor_id']);
            $table->dropColumn('type');
        });
    }
};
