<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * Covers the per-service memory report for an installed update or recorded trial.
 */
#[TestSubject('scripts/lib/service-memory.jq')]
final class ServiceMemoryReportTest extends EngineTestCase
{
    private string $folder;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = sys_get_temp_dir().'/service-memory-'.Str::random(8);
        File::ensureDirectoryExists($this->folder);
    }

    #[Override]
    protected function tearDown(): void
    {
        File::deleteDirectory($this->folder);

        parent::tearDown();
    }

    public function test_it_flags_the_old_background_limit_and_accepts_the_new_one(): void
    {
        $used = 475 * 1024 * 1024;
        $peak = 485 * 1024 * 1024;
        $oldLimit = 512 * 1024 * 1024;
        $newLimit = 2048 * 1024 * 1024;

        $failed = $this->report(
            "old\tbackground\tHook workers\t{$oldLimit}\t{$used}\t{$used}",
            "old\tbackground\tHook workers\t{$oldLimit}\t{$used}\t{$peak}",
        );
        $passed = $this->report(
            "new\tbackground\tHook workers\t{$newLimit}\t{$used}\t{$used}",
            "new\tbackground\tHook workers\t{$newLimit}\t{$used}\t{$peak}",
        );

        $this->assertSame('background', $failed['overLimit'][0]['service']);
        $this->assertSame('Hook workers', $failed['overLimit'][0]['role']);
        $this->assertSame($oldLimit, $failed['overLimit'][0]['limitBytes']);
        $this->assertSame($used, $failed['overLimit'][0]['idleBytes']);
        $this->assertTrue($failed['overLimit'][0]['idleOverLimit']);
        $this->assertFalse($failed['overLimit'][0]['peakOverLimit']);
        $this->assertSame([], $passed['overLimit']);
    }

    public function test_it_flags_peaks_and_missing_samples_without_guessing_an_unset_limit(): void
    {
        $idle = "job\tlong\tTransfers\t1000\t800\t800\nvanished\tchecks\tChecks\t1000\t45\t50";
        $peak = "job\tlong\tTransfers\t1000\t900\t951\nnew\tturns\tTurns\t0\t8000\t10000";
        $report = $this->report($idle, $peak);

        $this->assertCount(1, $report['overLimit']);
        $this->assertSame('long', $report['overLimit'][0]['service']);
        $this->assertSame(951, $report['overLimit'][0]['peakBytes']);
        $this->assertFalse($report['overLimit'][0]['idleOverLimit']);
        $this->assertTrue($report['overLimit'][0]['peakOverLimit']);
        $this->assertSame(['checks'], $report['missing']);
    }

    public function test_the_background_limit_grows_with_the_number_of_hook_workers(): void
    {
        $small = $this->hookBudget(8);
        $large = $this->hookBudget(24);

        $this->assertSame(['workers' => 6, 'limitMiB' => 2048], $small);
        $this->assertSame(16, $large['workers']);
        $this->assertGreaterThan($small['limitMiB'], $large['limitMiB']);
        $this->assertGreaterThan($large['workers'] * 150, $large['limitMiB']);
    }

    public function test_a_restarted_container_has_no_complete_memory_sample(): void
    {
        $idle = "same/before\tapp\tWeb server\t1000\t500\t500";
        $peak = "same/after\tapp\tWeb server\t1000\t600\t700";
        $report = $this->report($idle, $peak);

        $this->assertSame(['app'], $report['missing']);
        $this->assertSame([], $report['overLimit']);
    }

    /**
     * Gives the worker count and memory limit for an engine with this many cores.
     *
     * @return array{workers: int, limitMiB: int}
     */
    private function hookBudget(int $cores): array
    {
        $library = base_path('installer');
        $filter = 'include "service-memory-budget"; hook_budget($cores)';
        $result = Process::run(['jq', '-n', '-L', $library, '--argjson', 'cores', (string) $cores, $filter]);

        return json_decode($result->throw()->output(), true, flags: JSON_THROW_ON_ERROR);
    }

    /**
     * Compares two container memory snapshots.
     *
     * @return array{overLimit: list<array<string, mixed>>, missing: list<string>, services: list<array<string, mixed>>}
     */
    private function report(string $idle, string $peak): array
    {
        $before = "{$this->folder}/idle.tsv";
        $after = "{$this->folder}/peak.tsv";
        File::put($before, $idle."\n");
        File::put($after, $peak."\n");
        $script = base_path('scripts/lib/service-memory.jq');
        $library = base_path('installer');
        $result = Process::run([
            'jq', '-n', '-L', $library, '--rawfile', 'idle', $before, '--rawfile', 'peak', $after, '-f', $script,
        ]);

        return json_decode($result->throw()->output(), true, flags: JSON_THROW_ON_ERROR);
    }
}
