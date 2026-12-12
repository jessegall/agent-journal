<?php

declare(strict_types=1);

use App\Models\Support\ShapeEmbeddingSchemaBuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Every segment shape the shell has seen: its actions once known, its embedding vector, and for a shape without
 * actions the labelled shape nearest to it, worked out when the shapes were calibrated.
 */
return new class extends Migration
{
    /**
     * Creates the shape table and its nearest shape function.
     */
    public function up(): void
    {
        Schema::create('shell_dynamic_shape_embeddings', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->text('shape')->unique();
            $table->text('program');
            $table->jsonb('actions')->nullable();
            $table->text('nearest_shape')->nullable();
            $table->double('nearest_similarity')->nullable();
            $table->timestamps();
        });

        new ShapeEmbeddingSchemaBuilder(Schema::getConnection())->create();
    }

    /**
     * Drops the shape table and its function.
     */
    public function down(): void
    {
        new ShapeEmbeddingSchemaBuilder(Schema::getConnection())->drop();
        Schema::dropIfExists('shell_dynamic_shape_embeddings');
    }
};
