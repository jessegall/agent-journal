<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Adds the frame that yielded a frame; none for a root and for a frame saved before this.
     */
    public function up(): void
    {
        Schema::table('actor_frames', function (Blueprint $table): void {
            $table->ulid('parent_id')->nullable();
        });
    }

    /**
     * Takes the column away.
     */
    public function down(): void
    {
        Schema::table('actor_frames', function (Blueprint $table): void {
            $table->dropColumn('parent_id');
        });
    }
};
