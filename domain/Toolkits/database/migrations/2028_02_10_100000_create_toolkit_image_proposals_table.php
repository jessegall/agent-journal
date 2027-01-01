<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('toolkit_image_proposals', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('actor_id', 64)->index();
            $table->foreignUlid('image_id')->index()->constrained('toolkit_images')->cascadeOnDelete();

            $table->string('name', 120);
            $table->string('toolkit_key', 64)->nullable();
            $table->text('lines');
            $table->string('check', 200);
            $table->text('reason');
            $table->text('approved_lines')->nullable();
            $table->string('digest', 64);
            $table->string('status', 16)->index();
            $table->text('answer')->nullable();
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('toolkit_image_proposals');
    }
};
