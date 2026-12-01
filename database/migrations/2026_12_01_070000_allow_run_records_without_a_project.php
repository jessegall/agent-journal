<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * What a run records carries the run's project, which a run in an agent's scratch folder does not have: its evidence,
 * its assessments and its receipts allow none, as the runs and outputs already do.
 */
return new class extends Migration
{
    private const array TABLES = ['evidence_permits', 'evidence_reads', 'output_assessments', 'result_receipts'];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            DB::statement("alter table {$table} alter column project_id drop not null");
        }
    }
};
