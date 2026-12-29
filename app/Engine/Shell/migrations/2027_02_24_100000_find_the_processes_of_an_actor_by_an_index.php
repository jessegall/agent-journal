<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Finds the processes of an actor, those without a number too.
     */
    public function up(): void
    {
        Schema::table('processes', static function (Blueprint $table): void {
            $table->index('actor_id');
        });
    }
};
