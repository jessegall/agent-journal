<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * An index on the state type and actor of each frame: delivering an event asks which actors hold states of some types,
 * which read the whole table before.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('actor_frames', function (Blueprint $table): void {
            $table->index(['type', 'actor_id']);
        });
    }
};
