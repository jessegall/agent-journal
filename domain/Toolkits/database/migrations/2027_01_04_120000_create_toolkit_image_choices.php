<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Keeps the image an agent was started on in place of its profile's.
     */
    public function up(): void
    {
        Schema::create('toolkit_image_choices', static function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('toolkit_image_id')->constrained('toolkit_images')->cascadeOnDelete();
            $table->ulid('actor_id')->unique();
            $table->timestampsTz();
        });
    }
};
