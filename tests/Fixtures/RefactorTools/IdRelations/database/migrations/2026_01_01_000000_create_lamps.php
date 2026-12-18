<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lamps', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('reading_room_id')->constrained('rooms');
            $table->ulid('actor_id');
            $table->ulid('shade_id');
            $table->ulid('spare_shade_id');
        });
    }
};
