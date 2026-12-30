<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Support;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\ContainerLimit;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\MountSource;
use App\Engine\Health\Commands\RecordHealth\RecordHealthCommand;
use App\Engine\Health\Dto\HealthReading;
use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Plugins\Data\SkippedRuleData;
use Domain\Plugins\Dto\CheckerDescription;
use Domain\Plugins\Dto\CheckoutSnapshot;
use Domain\Plugins\Dto\CheckReport;
use Domain\Plugins\Dto\FilesToCheck;
use Domain\Plugins\Dto\ReportedFinding;
use Domain\Plugins\Enums\CheckRunState;
use Domain\Plugins\Support\CodeCommandmentsChecker;
use Domain\Plugins\Support\PluginDataVolume;
use Domain\Plugins\Support\WholeProjectChecker;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\WritesMachineFiles;

#[TestSubject(CodeCommandmentsChecker::class)]
final class CodeCommandmentsCheckerTest extends EngineTestCase
{
    use WritesMachineFiles;

    /**
     * The most bytes Linux takes for one variable of a program, with its name.
     */
    private const int LONGEST_VARIABLE = 131_072;

    private const string SNAPSHOT = "head\tabc\nreach\tchanges\nchange\t M\tsrc/Order.php\n"
        ."change\tD \tsrc/Gone.php\nchange\t??\tnotes.md\nchange\tR \tsrc/Old.php -> src/New.php\n"
        ."lines\t3\t9\tsrc/Order.php\nlines\t20\t20\tsrc/Order.php\nfile\tf00\t3\tsrc/Order.php\nfile\tf01\t3\tsrc/New.php\n"
        ."file\tf02\t3\tsrc/Same.php\nresult\tcaptured\n";

    private const string PROJECT = '01JPR0JECTAAAAAAAAAAAAAAAA';

    private const array REPORT = [
        'version' => 1,
        'checker' => '8.20.4',
        'revision' => 'abc',
        'complete' => true,
        'rules' => [
            'checked' => ['line-width'],
            'skipped' => [[
                'rule' => 'x',
                'reason' => 'reads-beyond-one-file',
            ]],
        ],
        'files' => [
            'checked' => ['src/Order.php'],
            'unchecked' => [],
        ],
        'findings' => [],
    ];

    /**
     * How far the check came, each time.
     *
     * @var list<array{int, int}>
     */
    private array $progress = [];

    /**
     * The stage the check was on and how much of it was done, each time it named one.
     *
     * @var list<array{string, int}>
     */
    private array $steps = [];

    /**
     * The seconds that pass before each batch begins.
     */
    private int $secondsPerBatch = 0;

    /**
     * Whether the check may go on.
     */
    private bool $goesOn = true;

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
            [
                'path' => 'src/Order.php',
                'lines' => [[3, 9], [20, 20]],
            ],
            ['path' => 'src/New.php'],
        ], self::filesHandedTo($start->environmentEntries()));
    }

    public function test_a_whole_project_is_checked_at_once_with_a_memory_of_its_own_that_stays(): void
    {
        $docker = $this->dockerPrints(3, [
            ...self::REPORT,
            'complete' => false,
            'files' => null,
            'languages' => [
                [
                    'language' => 'PHP',
                    'files' => 2,
                    'unread' => 0,
                ],
                [
                    'language' => 'C#',
                    'files' => 0,
                    'unread' => 1,
                    'reason' => 'language-unavailable',
                ],
            ],
            'findings' => [
                [
                    'rule' => 'line-width',
                    'path' => 'a.php',
                    'line' => 3,
                    'text' => 'Too wide',
                ],
                [
                    'rule' => 'line-width',
                    'path' => 'b.vue',
                    'line' => 3,
                    'text' => 'Too wide',
                ],
            ],
        ]);

        $docker->errors = "Reading 2 files\n\e]9;4;1;50\x07";

        $printed = "head\tabc\nfile\tf00\t3\ta.php\nfile\tf00\t3\tc.php\nfile\tf01\t3\tb.vue\nresult\tcaptured\n";
        $report = $this->reportOn($printed);
        $start = $docker->startedContainers[0];

        $this->assertCount(1, $docker->startedContainers);
        $this->assertTrue($start->isIsolated && $start->isOffline && $start->mounts[0]->isReadOnly);
        $this->assertEquals(WholeProjectChecker::memoryOf(self::PROJECT)->mountAt('/cache', false), $start->mounts[1]);
        $this->assertEquals(self::dataFolder()->mountAt('/data', false), $start->mounts[2]);
        $this->assertContains('REPORT=/data/report.json', $start->environmentEntries());
        $this->assertNotContains('READS=files', $start->environmentEntries());
        $this->assertSame(['a.php'], array_column($report->findings, 'path'));
        $this->assertSame(2, $report->coverage->readFileCount());
        $this->assertSame('language-unavailable', $report->coverage->languages[1]->reason->get());
    }

    public function test_a_scan_keeps_what_the_checker_said_of_its_work_and_of_a_rule_that_stopped(): void
    {
        $skipped = ['rules' => [
            'checked' => [],
            'skipped' => [[
                'rule' => 'line-width',
                'reason' => 'rule-failed',
            ]],
        ]];

        $docker = $this->dockerPrints(3, [
            ...self::REPORT,
            ...$skipped,
            'complete' => false,
        ]);

        $docker->errors = "⚠ line-width failed and was skipped — everything else still ran: index out of range in a.php\n"
            ."· read 2 files in 0.1s (2 from the cache, 0 by the bridges), judged in 0.2s (4 rule answers from memory, 0 asked): 0 sins\n";

        $report = $this->reportOn("head\tabc\nfile\tf00\t3\ta.php\nresult\tcaptured\n");

        $this->assertContains('PROJECT='.strtolower(self::PROJECT), $docker->startedContainers[0]->environmentEntries());
        $this->assertStringStartsWith('read 2 files', $report->coverage->work->get());
        $this->assertSame('index out of range in a.php', $report->coverage->skipped[0]->detail->get());
    }

    public function test_a_scan_takes_two_processors_only_when_the_machine_has_them_to_spare(): void
    {
        $this->writeMachine(16, 16, 8);

        $docker = $this->dockerPrints(0, self::REPORT);
        $printed = "head\tabc\nfile\tf00\t3\ta.php\nresult\tcaptured\n";

        $this->reportOn($printed);
        $this->dispatch(new RecordHealthCommand([new HealthReading(HealthMeasure::Processor, 99, 90)]));
        $this->reportOn($printed);

        [$spare, $full] = $docker->startedContainers;

        $this->assertEquals(new Some(ContainerLimit::of(cores: 2, memory: 2)), $spare->limit);
        $this->assertEquals(new Some(ContainerLimit::of(cores: 1, memory: 2)), $full->limit);
    }

    public function test_every_scan_of_a_project_stands_at_one_path_with_the_memory_of_the_project(): void
    {
        $docker = $this->dockerPrints(0, self::REPORT);
        $printed = "head\tabc\nfile\tf00\t3\ta.php\nresult\tcaptured\n";

        $this->reportOn($printed);
        $this->reportOn($printed);

        [$first, $second] = $docker->startedContainers;

        $this->assertContains('FOLDER=/snapshots/project', $first->environmentEntries());
        $this->assertSame($first->environmentEntries(), $second->environmentEntries());
        $this->assertSame('/snapshots/project', $first->mounts[0]->target);
        $this->assertSame('/snapshots/project', $second->mounts[0]->target);
        $this->assertEquals($first->mounts[1], $second->mounts[1]);
    }

    public function test_a_check_of_a_whole_project_says_how_far_it_is_and_ends_when_it_may_not_go_on(): void
    {
        $docker = $this->dockerPrints(0, self::REPORT);

        $docker->isStillRunning = true;
        $docker->errors = "\e]9;4;1;50\x07";

        $this->goesOn = false;

        $report = $this->reportOn("head\tabc\nfile\tf00\t3\ta.php\nfile\tf01\t3\tb.php\nresult\tcaptured\n");

        $this->assertSame([[2, 2]], $this->progress);
        $this->assertSame([['reading', 100]], $this->steps);
        $this->assertSame('checker-timeout', $report->reason()->get());
    }

    #[TestWith(["Reading 2 files\n\e]9;4;3;0\x07\n", [['reading', 0]], [[0, 2]]])]
    #[TestWith(["Reading 2 files\n\e]9;4;1;20\x07\n", [['reading', 40]], [[0, 2]]])]
    #[TestWith([
        "Reading 2 files\n\e]9;4;1;50\x07\nJudging by 150 rules\n\e]9;4;1;70\x07\n",
        [['judging', 0]],
        [[2, 2]],
    ])]
    public function test_a_scan_says_whether_it_reads_or_judges_and_how_far_it_read(
        string $printed,
        array $steps,
        array $progress,
    ): void {
        $docker = $this->dockerPrints(0, self::REPORT);

        $docker->isStillRunning = true;
        $docker->errors = $printed;

        $this->goesOn = false;

        $this->reportOn("head\tabc\nfile\tf00\t3\ta.php\nfile\tf01\t3\tb.php\nresult\tcaptured\n");

        $this->assertSame($steps, $this->steps);
        $this->assertSame($progress, $this->progress);
    }

    public function test_a_changed_file_that_is_no_php_is_judged_with_the_project_around_it(): void
    {
        $docker = $this->dockerPrints(0, self::REPORT);
        $printed = "head\tabc\nreach\tchanges\nchange\t M\ta.vue\nfile\tf00\t3\ta.vue\nresult\tcaptured\n";

        $this->reportOn($printed, ['**/*.php', '**/*.vue']);

        $environment = $docker->startedContainers[0]->environmentEntries();

        $this->assertSame([['path' => 'a.vue']], self::filesHandedTo($environment));
        $this->assertNotContains('READS=files', $environment);
    }

    public function test_thousands_of_changed_files_go_to_the_container_in_pieces_that_each_fit_in_a_variable(): void
    {
        $docker = $this->dockerPrints(0, self::REPORT);
        $names = array_map(static fn (int $number): string => hash('sha256', (string) $number).'.vue', range(1, 4000));
        $lines = array_map(static fn (string $name): string => "change\t M\t{$name}\nfile\tf00\t3\t{$name}\n", $names);

        $this->reportOn("head\tabc\nreach\tchanges\n".implode('', $lines)."result\tcaptured\n", ['**/*.vue']);

        $environment = $docker->startedContainers[0]->environmentEntries();
        $longest = max(array_map(strlen(...), $environment));

        $this->assertEqualsCanonicalizing($names, array_column(self::filesHandedTo($environment), 'path'));
        $this->assertLessThan(self::LONGEST_VARIABLE, $longest);
        $this->assertNotEmpty(preg_grep('/^CHANGES_1=/', $environment));
    }

    public function test_the_projects_own_settings_leave_out_files_and_rules(): void
    {
        $finding = [
            'path' => 'src/Order.php',
            'line' => 3,
            'text' => '',
        ];

        $docker = $this->dockerPrints(0, [
            ...self::REPORT,
            'findings' => [
                [
                    'rule' => 'inline-argument',
                    ...$finding,
                ],
                [
                    'rule' => 'ternary-work',
                    ...$finding,
                ],
            ],
        ]);

        $config = json_encode([
            'paths' => ['app', 'domain'],
            'exclude' => ['**/tests', 'app/generated', '**/Models/Concerns/Api'],
            'disable' => [
                'sins' => ['InlineArgument'],
                'detectors' => ['php/LineWidthDetector'],
            ],
        ]);

        $paths = [
            'app/Order.php',
            'app/generated/Types.php',
            'domain/Shop/src/Cart.php',
            'domain/Shop/src/Models/Concerns/Api/CartApi.php',
            'domain/Shop/tests/CartTest.php',
            'tools/build.php',
        ];

        $files = array_map(static fn (string $path): string => "change\t M\t{$path}\nfile\tf00\t3\t{$path}", $paths);

        $printed = [
            "head\tabc",
            "reach\tchanges",
            'config'."\t".base64_encode((string) $config),
            ...$files,
            "result\tcaptured\n",
        ];

        $report = $this->reportOn(implode("\n", $printed));

        $this->assertSame([
            ['path' => 'app/Order.php'],
            ['path' => 'domain/Shop/src/Cart.php'],
        ], self::filesHandedTo($docker->startedContainers[0]->environmentEntries()));

        $this->assertSame(['ternary-work'], array_column($report->findings, 'rule'));
        $this->assertSame([], $report->coverage->checked);
    }

    public function test_settings_that_cannot_be_read_are_said_in_the_report(): void
    {
        $this->dockerPrints(0, self::REPORT);

        $report = $this->reportOn("head\tabc\nconfig\t".base64_encode('{')."\nfile\tf00\t3\ta.php\nresult\tcaptured\n");

        $this->assertSame('config-unreadable', $report->coverage->skipped[0]->reason->get());
        $this->assertSame('.commandments/config.json', $report->coverage->skipped[0]->file->get());
    }

    public function test_only_a_complete_report_without_findings_has_passed(): void
    {
        $rule = [
            'rule' => 'line-width',
            'path' => 'src/Order.php',
            'line' => 3,
            'text' => 'Too wide',
        ];

        $unchecked = [
            'checked' => [],
            'unchecked' => [[
                'path' => 'src/New.php',
                'reason' => 'file-missing',
            ]],
        ];

        $this->dockerPrints(0, [
            ...self::REPORT,
            'findings' => [$rule],
        ]);

        $found = $this->reportOn(self::SNAPSHOT);

        $this->dockerPrints(3, [
            ...self::REPORT,
            'complete' => false,
            'files' => $unchecked,
        ]);

        $incomplete = $this->reportOn(self::SNAPSHOT);

        $this->assertSame(CheckRunState::Findings, $found->state);
        $this->assertEquals([new ReportedFinding(...$rule)], $found->findings);
        $this->assertSame(CheckRunState::Incomplete, $incomplete->state);
        $this->assertSame(SkippedRuleData::EVERY_RULE, $incomplete->coverage->skipped[0]->rule->get());
        $this->assertSame('file-missing', $incomplete->coverage->skipped[0]->reason->get());
    }

    public function test_a_checker_without_a_report_is_incomplete_with_the_reason(): void
    {
        $this->dockerPrints(1, self::REPORT);
        $this->assertSame('checker-failed', $this->reportOn(self::SNAPSHOT)->coverage->reason->get());

        $this->dockerPrints(0, ['version' => 2]);
        $this->assertSame('unreadable-report', $this->reportOn(self::SNAPSHOT)->coverage->reason->get());

        $this->dockerPrints(0, self::REPORT)->isStillRunning = true;

        $this->assertSame('checker-timeout', $this->reportOn(self::SNAPSHOT)->coverage->reason->get());

        $this->assertSame('no-files', $this->reportOn("head\tabc\nresult\tcaptured\n")->coverage->reason->get());
    }

    public function test_a_large_project_is_checked_in_batches_and_a_batch_without_a_report_leaves_the_others(): void
    {
        $findings = [
            [
                'rule' => 'line-width',
                'path' => 'file0.php',
                'line' => 3,
                'text' => 'Too wide',
            ],
            [
                'rule' => 'line-width',
                'path' => 'file1000.php',
                'line' => 9,
                'text' => 'Too wide',
            ],
        ];

        $docker = $this->dockerPrints(0, self::REPORT);

        $docker->containerExitCodes = [0, 137, 0];
        $docker->containersOutOfMemory = [1];
        $docker->errors = "one\ntwo";

        $docker->containerOutputs = array_map(
            static fn (array $found): string => (string) json_encode([
                ...self::REPORT,
                'findings' => $found,
            ]),
            [[$findings[0]], [], [$findings[1]]],
        );

        $report = $this->reportOn(self::snapshotOf(1001));

        $batches = array_map(
            static fn (ContainerStart $start): int => count(self::filesHandedTo($start->environmentEntries())),
            $docker->startedContainers,
        );

        $this->assertSame([500, 500, 1], $batches);
        $this->assertSame([[0, 1001], [500, 1001], [1000, 1001]], $this->progress);
        $this->assertSame(CheckRunState::Findings, $report->state);
        $this->assertEquals([new ReportedFinding(...$findings[0]), new ReportedFinding(...$findings[1])], $report->findings);
        $this->assertFalse($report->coverage->isComplete);
        $this->assertSame(['line-width'], $report->coverage->checked);
        $this->assertTrue($report->reason()->isEmpty());

        $missed = array_filter($report->coverage->skipped, static fn (SkippedRuleData $skipped): bool => $skipped->isWholeFile());

        $this->assertCount(500, $missed);
        $this->assertSame([SkippedRuleData::EVERY_RULE], array_values(array_unique(array_map(static fn (SkippedRuleData $skipped): string => $skipped->rule->get(), $missed))));
        $this->assertCount(501, $report->coverage->skipped);
        $this->assertSame(['checker-out-of-memory'], array_values(array_unique(array_map(static fn (SkippedRuleData $skipped): string => $skipped->reason->get(), $missed))));
    }

    public function test_what_the_checker_printed_as_errors_is_logged_and_kept_out_of_the_report(): void
    {
        $log = Log::spy();
        $docker = $this->dockerPrints(0, self::REPORT);

        $docker->errors = implode("\n", range(1, 30));

        $this->assertSame(CheckRunState::Passed, $this->reportOn(self::SNAPSHOT)->state);

        $log->shouldNotHaveReceived('warning');

        $docker->exitCode = 1;

        $this->reportOn(self::SNAPSHOT);

        $log->shouldHaveReceived('warning')->once()->withArgs(
            static fn (string $message, array $context): bool => $context['reason'] === 'checker-failed'
                && $context['errors'] === implode("\n", range(11, 30)),
        );
    }

    public function test_batches_that_cannot_begin_in_time_are_left_out(): void
    {
        $docker = $this->dockerPrints(0, self::REPORT);

        $this->secondsPerBatch = 700;

        $report = $this->reportOn(self::snapshotOf(1001));

        $this->assertCount(1, $docker->startedContainers);
        $this->assertSame(CheckRunState::Incomplete, $report->state);
        $this->assertCount(501, $report->coverage->missedFiles()->get('checker-timeout'));
    }

    public function test_no_other_batch_begins_once_the_check_does_not_go_on(): void
    {
        $docker = $this->dockerPrints(0, self::REPORT);

        $this->goesOn = false;

        $this->reportOn(self::snapshotOf(1001));

        $this->assertSame([], $docker->startedContainers);
    }

    /**
     * @param  string  $printed
     * @param  list<string>  $patterns
     * @return CheckReport
     */
    private function reportOn(string $printed, array $patterns = ['**/*.php']): CheckReport
    {
        $description = CheckerDescription::declared([
            'key' => 'code-commandments',
            'files' => $patterns,
            'settings' => '.commandments/config.json',
        ], []);

        $snapshot = CheckoutSnapshot::fromPrinted('copy', $printed);
        $files = FilesToCheck::every()->narrowedTo($description->files);

        return $this->app->make(CodeCommandmentsChecker::class)
            ->reportOn(self::PROJECT, self::dataFolder(), $description, $snapshot, $files, $this->advance(...));
    }

    /**
     * The folder the plugin keeps in the project.
     */
    private static function dataFolder(): MountSource
    {
        return PluginDataVolume::of(self::PROJECT, 'code-commandments');
    }

    /**
     * Keeps how far the check came, and lets it go on while it may.
     */
    private function advance(int $checked, int $total, Option $step = new None()): bool
    {
        foreach ($step as $named) {
            $this->steps[] = [$named->stage->value, $named->percentage];
        }

        $this->progress[] = [$checked, $total];

        $this->travel($this->secondsPerBatch)->seconds();

        return $this->goesOn;
    }

    /**
     * What a copy prints in which so many PHP files changed.
     */
    private static function snapshotOf(int $files): string
    {
        $lines = array_map(
            static fn (int $number): string => "change\t M\tfile{$number}.php\nfile\tf00\t3\tfile{$number}.php",
            range(0, $files - 1),
        );

        return implode("\n", ["head\tabc", "reach\tchanges", ...$lines, "result\tcaptured\n"]);
    }

    /**
     * @param  int  $exitCode
     * @param  array<string, mixed>  $report
     * @return SeenDocker
     */
    private function dockerPrints(int $exitCode, array $report): SeenDocker
    {
        $docker = new SeenDocker();

        $this->app->instance(DockerService::class, $docker);

        $this->forgetSharedServices();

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
        $pieces = array_filter($environment, static fn (string $entry): bool => str_starts_with($entry, 'CHANGES_'));
        $packed = implode('', array_map(static fn (string $entry): string => Str::after($entry, '='), $pieces));

        return (array) json_decode((string) gzdecode(base64_decode($packed)), true);
    }
}
