<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * How long hooks stood at the front door before PHP had a place for them, added up as the times of their answers are.
 */
return new class extends Migration
{
    /**
     * The limits of the steps of time, in milliseconds; a longer time counts under more.
     */
    private const array STEPS = ['10', '25', '50', '100', '250', '500', '1000', '5000', 'more'];

    /**
     * Adds the columns, which hold nothing for the hours before.
     */
    public function up(): void
    {
        Schema::table('hook_hours', static function (Blueprint $table): void {
            $table->unsignedInteger('doors')->default(0);
            $table->unsignedBigInteger('door_ms')->default(0);
            $table->unsignedInteger('door_max_ms')->default(0);

            foreach (self::STEPS as $step) {
                $table->unsignedInteger("door_{$step}")->default(0);
            }
        });
    }

    /**
     * Removes the columns.
     */
    public function down(): void
    {
        $steps = array_map(static fn (string $step): string => "door_{$step}", self::STEPS);

        Schema::table('hook_hours', static function (Blueprint $table) use ($steps): void {
            $table->dropColumn(['doors', 'door_ms', 'door_max_ms', ...$steps]);
        });
    }
};
