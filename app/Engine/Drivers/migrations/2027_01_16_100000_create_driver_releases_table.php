<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Creates the releases of each driver the journal found by itself, each with the npm lock its image is built from
     * and the models it lists.
     */
    public function up(): void
    {
        Schema::create('driver_releases', static function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->string('driver', 40);
            $table->string('version', 60);

            $table->text('package_json');
            $table->text('package_lock');

            $table->jsonb('models')->nullable();

            $table->string('status', 20);
            $table->text('refusal')->nullable();

            $table->timestampTz('created_at');
            $table->timestampTz('updated_at');

            $table->unique(['driver', 'version']);
        });
    }
};
