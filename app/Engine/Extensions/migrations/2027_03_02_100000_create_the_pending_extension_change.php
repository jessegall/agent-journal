<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Makes the one row of the change of an extension that was approved last.
     */
    public function up(): void
    {
        Schema::create('pending_extension_changes', function (Blueprint $table): void {
            $table->ulid('id')->primary();

            // There is one change at a time, which the unique value of this column holds to.
            $table->boolean('is_current')->default(true)->unique();

            $table->string('type');
            $table->ulid('target_id');

            $table->timestampTz('requested_at');
            $table->timestampTz('handed_over_at')->nullable();
            $table->timestampTz('stopped_at')->nullable();

            $table->timestampsTz();
        });
    }
};
