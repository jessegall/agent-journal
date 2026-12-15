<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Keeps which agent's own folder an unused volume is, and the name the agent had.
     */
    public function up(): void
    {
        Schema::table('unused_volumes', function (Blueprint $table): void {
            $table->ulid('scratch_volume_id')->nullable();

            $table->string('agent_name')->nullable();
        });
    }
};
