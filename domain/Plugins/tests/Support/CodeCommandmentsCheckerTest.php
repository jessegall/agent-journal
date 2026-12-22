<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Support;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\ShortLivedContainerRunner;
use Domain\Plugins\Dto\CheckoutSnapshot;
use Domain\Plugins\Dto\CheckReport;
use Domain\Plugins\Enums\CheckRunState;
use Domain\Plugins\Models\PluginRelease;
use Domain\Plugins\Support\CodeCommandmentsChecker;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(CodeCommandmentsChecker::class)]
final class CodeCommandmentsCheckerTest extends EngineTestCase
{
    private const string SNAPSHOT = "head\tabc\nchange\t M\tsrc/Order.php\nchange\tD \tsrc/Gone.php\n"
        ."change\t??\tnotes.md\nchange\tR \tsrc/Old.php -> src/New.php\nlines\t3\t9\tsrc/Order.php\n"
        ."lines\t20\t20\tsrc/Order.php\nfile\tf00\t3\tsrc/Order.php\nfile\tf01\t3\tsrc/New.php\n"
        ."file\tf02\t3\tsrc/Same.php\nresult\tcaptured\n";

    private const array REPORT = [
        'version' => 1,
        'checker' => '8.20.4',
        'revision' => 'abc',
        'complete' => true,
        'rules' => ['checked' => ['line-width'], 'skipped' => [['rule' => 'x', 'reason' => 'reads-beyond-one-file']]],
        'files' => ['checked' => ['src/Order.php'], 'unchecked' => []],
        'findings' => [],
    ];

    public function test_the_checker_reads_the_changed_php_files_in_a_container_that_can_reach_and_write_nothing(): void
    {
        $docker = $this->dockerPrints(0, self::REPORT);

        $report = $this->reportOn(self::SNAPSHOT);
        $start = $docker->startedContainers[0];

        $this->assertSame(CheckRunState::Passed, $report->state);
        $this->assertTrue($start->isIsolated);
        $this->assertTrue($start->isOffline);
        $this->assertTrue($start->hasBoundedLogs);
        $this->assertTrue($start->limit->isDefined());
        $this->assertTrue($start->mounts[0]->isReadOnly);
        $this->assertSame([
            ['path' => 'src/Order.php', 'lines' => [[3, 9], [20, 20]]],
            ['path' => 'src/New.php'],
        ], self::filesHandedTo($start->environmentEntries()));
    }

    public function test_a_checkout_without_changes_is_checked_whole(): void
    {
        $docker = $this->dockerPrints(0, self::REPORT);

        $this->reportOn("head\tabc\nfile\tf00\t3\ta.php\nfile\tf01\t3\tb.md\nresult\tcaptured\n");

        $files = self::filesHandedTo($docker->startedContainers[0]->environmentEntries());

        $this->assertSame([['path' => 'a.php']], $files);
    }

    public function test_only_a_complete_report_without_findings_has_passed(): void
    {
        $finding = ['rule' => 'line-width', 'path' => 'src/Order.php', 'line' => 3, 'text' => 'Too wide'];
        $unchecked = ['checked' => [], 'unchecked' => [['path' => 'src/New.php', 'reason' => 'file-missing']]];

        $this->dockerPrints(0, [...self::REPORT, 'findings' => [$finding]]);
        $found = $this->reportOn(self::SNAPSHOT);

        $this->dockerPrints(3, [...self::REPORT, 'complete' => false, 'files' => $unchecked]);
        $incomplete = $this->reportOn(self::SNAPSHOT);

        $this->assertSame(CheckRunState::Findings, $found->state);
        $this->assertSame([$finding], $found->findings);
        $this->assertSame(CheckRunState::Incomplete, $incomplete->state);
        $this->assertSame('file-missing', $incomplete->coverage['skipped'][0]['reason']);
    }

    public function test_a_checker_without_a_report_is_incomplete_with_the_reason(): void
    {
        $this->dockerPrints(1, self::REPORT);
        $this->assertSame('checker-failed', $this->reportOn(self::SNAPSHOT)->coverage['reason']);

        $this->dockerPrints(0, ['version' => 2]);
        $this->assertSame('unreadable-report', $this->reportOn(self::SNAPSHOT)->coverage['reason']);

        $this->dockerPrints(0, self::REPORT)->isStillRunning = true;
        $this->assertSame('checker-timeout', $this->reportOn(self::SNAPSHOT)->coverage['reason']);

        $this->assertSame('no-php-files', $this->reportOn("head\tabc\nresult\tcaptured\n")->coverage['reason']);
    }

    private function reportOn(string $printed): CheckReport
    {
        $release = new PluginRelease();
        $release->manifest = ['protocolVersion' => 1];
        $checker = new CodeCommandmentsChecker($this->app->make(ShortLivedContainerRunner::class));

        return $checker->reportOn($release, '', CheckoutSnapshot::fromPrinted('copy', $printed));
    }

    /**
     * @param  array<string, mixed>  $report
     */
    private function dockerPrints(int $exitCode, array $report): SeenDocker
    {
        $docker = new SeenDocker();

        $this->app->instance(DockerService::class, $docker);

        $docker->exitCode = $exitCode;
        $docker->output = (string) json_encode($report);

        return $docker;
    }

    /**
     * The files the container was asked to check.
     *
     * @param  list<string>  $environment
     * @return array<array-key, mixed>
     */
    private static function filesHandedTo(array $environment): array
    {
        $entry = array_find($environment, static fn (string $entry): bool => str_starts_with($entry, 'CHANGES='));
        $packed = base64_decode(substr((string) $entry, strlen('CHANGES=')));

        return (array) json_decode((string) gzdecode($packed), true);
    }
}
