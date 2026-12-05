<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One simple command of a run's shell line is a segment: its table, its own columns and every column that points at it
 * say so.
 */
return new class extends Migration
{
    private const array POINTING_TABLES = [
        'evidence_reads',
        'output_assessments',
        'output_chunks',
        'reader_positions',
        'result_receipts',
    ];

    public function up(): void
    {
        Schema::rename('part_runs', 'segment_runs');
        Schema::table('segment_runs', function (Blueprint $table): void {
            $table->renameColumn('part_id', 'segment_id');
            $table->renameColumn('parent_part_run_id', 'parent_segment_run_id');
        });

        foreach (self::POINTING_TABLES as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->renameColumn('part_run_id', 'segment_run_id');
            });
        }
    }
};
