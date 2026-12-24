<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Each finding of a check run as a row of its own, so a page of them is read without the others.
 */
return new class extends Migration
{
    /**
     * How many findings one write holds.
     */
    private const int WRITE_SIZE = 1000;

    /**
     * Creates the plugin_findings table and moves the findings each run holds as one text to it; the run keeps how many
     * there are.
     */
    public function up(): void
    {
        Schema::create('plugin_findings', static function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('run_id')->constrained('plugin_check_runs')->cascadeOnDelete();
            $table->unsignedInteger('position');
            $table->text('rule');
            $table->text('path');
            $table->unsignedInteger('line');
            $table->text('text');

            // The first two folders of the path, such as domain/Plugins, by which the findings are counted.
            $table->text('folder')
                ->storedAs("coalesce(rtrim(substring(path from '^(?:[^/]+/){1,2}'), '/'), '.')");

            $table->index(['run_id', 'path', 'line', 'position']);
            $table->index(['run_id', 'rule']);
            $table->index(['run_id', 'folder']);
        });

        Schema::table('plugin_check_runs', static function (Blueprint $table): void {
            $table->unsignedInteger('findings_count')->default(0);
        });

        foreach (DB::table('plugin_check_runs')->whereNotNull('findings')->orderBy('id')->pluck('id') as $runId) {
            $this->moveFindingsOf((string) $runId);
        }

        Schema::table('plugin_check_runs', static function (Blueprint $table): void {
            $table->dropColumn('findings');
        });
    }

    /**
     * Writes the findings the run holds as rows, and how many there are on the run.
     */
    private function moveFindingsOf(string $runId): void
    {
        $run = DB::table('plugin_check_runs')->where('id', $runId);
        $stored = json_decode((string) $run->value('findings'), true);
        $findings = array_values(array_filter((array) $stored, is_array(...)));
        $rows = [];

        foreach ($findings as $position => $finding) {
            $rows[] = [
                'id' => strtolower((string) Str::ulid()),
                'run_id' => $runId,
                'position' => $position,
                'rule' => self::textOf($finding, 'rule'),
                'path' => self::textOf($finding, 'path'),
                'line' => max(0, (int) self::textOf($finding, 'line')),
                'text' => self::textOf($finding, 'text'),
            ];
        }

        foreach (array_chunk($rows, self::WRITE_SIZE) as $chunk) {
            DB::table('plugin_findings')->insert($chunk);
        }

        $run->update(['findings_count' => count($rows)]);
    }

    /**
     * The text or number the finding holds under the key; empty for anything else.
     *
     * @param  array<array-key, mixed>  $finding
     * @param  string  $key
     * @return string
     */
    private static function textOf(array $finding, string $key): string
    {
        $value = $finding[$key] ?? '';

        return is_scalar($value) ? str_replace("\0", '', (string) $value) : '';
    }
};
