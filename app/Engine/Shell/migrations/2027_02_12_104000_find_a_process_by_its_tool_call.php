<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Gives the tool call an index of its own: the one with the run stands in the wrong order for a call alone.
     */
    public function up(): void
    {
        Schema::table('processes', static function (Blueprint $table): void {
            $table->index('tool_call_id');
        });
    }
};
