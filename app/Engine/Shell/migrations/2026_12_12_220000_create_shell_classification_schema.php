<?php

declare(strict_types=1);

use App\Engine\Shell\Models\Support\ShapeClassificationSchemaBuilder;
use Illuminate\Database\Migrations\Migration;

/**
 * The shell's classification database and its tables, empty, which the journal fills from the shipped files when a
 * worker starts; what agents classified is kept.
 */
return new class extends Migration
{
    /**
     * Creates the classification database when missing and its tables.
     */
    public function up(): void
    {
        $schema = app(ShapeClassificationSchemaBuilder::class);

        $schema->createDatabaseIfMissing();

        $schema->rebuild();
    }
};
