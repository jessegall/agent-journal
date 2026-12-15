<?php

declare(strict_types=1);

use App\Engine\Shell\Models\Support\ShapeClassificationSchemaBuilder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Drops the shipped shapes, their vectors and the nearest shape function; the classifications agents gave stay.
     */
    public function up(): void
    {
        app(ShapeClassificationSchemaBuilder::class)->rebuild();
    }
};
