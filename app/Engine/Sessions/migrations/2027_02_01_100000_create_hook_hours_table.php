<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * How long the hooks of agents took, added up per hour, driver, hook and sort of tool.
 */
return new class extends Migration
{
    /**
     * The limits of the steps of time, in milliseconds; a longer time counts under more.
     */
    private const array STEPS = ['10', '25', '50', '100', '250', '500', '1000', '5000', 'more'];

    /**
     * Makes the table.
     */
    public function up(): void
    {
        Schema::create('hook_hours', static function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->timestampTz('hour');

            $table->string('driver', 40);
            $table->string('hook_type', 20);
            $table->string('tool_type', 20);

            $table->unsignedInteger('hooks');
            $table->unsignedInteger('refused');
            $table->unsignedInteger('spoken');

            $table->unsignedBigInteger('replied_ms');
            $table->unsignedInteger('replied_max_ms');
            $table->unsignedBigInteger('walked_ms');
            $table->unsignedBigInteger('recorded_ms');
            $table->unsignedBigInteger('after_ms');

            $table->unsignedInteger('lines');
            $table->unsignedBigInteger('line_ms');

            $table->unsignedInteger('beside');
            $table->unsignedInteger('gaps');
            $table->unsignedInteger('gaps_too_short');
            $table->unsignedBigInteger('gap_ms');

            foreach (self::STEPS as $step) {
                $table->unsignedInteger("replied_{$step}");
                $table->unsignedInteger("gap_{$step}");
            }

            $table->unique(['hour', 'driver', 'hook_type', 'tool_type']);
        });
    }

    /**
     * Removes the table.
     */
    public function down(): void
    {
        Schema::dropIfExists('hook_hours');
    }
};
