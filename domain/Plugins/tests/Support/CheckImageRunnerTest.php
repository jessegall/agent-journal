<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Support;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Data\ContainerConfigData;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\MountSource;
use App\Engine\Docker\Dto\VolumeInspection;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Closure;
use Domain\Plugins\Dto\CheckImage;
use Domain\Plugins\Dto\CheckoutSnapshot;
use Domain\Plugins\Dto\CheckReport;
use Domain\Plugins\Dto\FilesToCheck;
use Domain\Plugins\Dto\PluginManifest;
use Domain\Plugins\Dto\ProjectFolders;
use Domain\Plugins\Enums\CheckRunState;
use Domain\Plugins\Enums\CheckTrigger;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Support\CheckImageRunner;
use Domain\Plugins\Support\CheckoutSnapshotter;
use Domain\Plugins\Support\PluginDataVolume;
use Domain\Plugins\Support\PluginMemoryVolume;
use Domain\Plugins\Support\ReleaseChecker;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\WritesMachineFiles;

#[TestSubject(CheckImageRunner::class)]
final class CheckImageRunnerTest extends EngineTestCase
{
    use WritesMachineFiles;

    private const string IMAGE = 'ghcr.io/someone/checker@sha256:'
        .'0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef';

    private const string PROJECT = '01JPR0JECTAAAAAAAAAAAAAAAA';

    private const array REPORT = [
        'version' => 1,
        'checker' => '1.0.0',
        'revision' => 'abc',
        'complete' => true,
        'rules' => [
            'checked' => ['long-word'],
            'skipped' => [],
        ],
        'files' => [
            'checked' => ['a.md'],
            'unchecked' => [],
        ],
        'findings' => [[
            'rule' => 'long-word',
            'path' => 'a.md',
            'line' => 3,
            'text' => 'Too long',
        ]],
    ];

    private SeenDocker $docker;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->docker = new SeenDocker();

        $this->docker->exitCode = 0;
        $this->docker->output = (string) json_encode(self::REPORT);

        $this->app->instance(DockerService::class, $this->docker);
    }

    public function test_the_image_reads_only_this_project_and_reaches_and_writes_nothing(): void
    {
        $report = $this->report();
        $start = $this->scan();
        $copy = MountSource::of(CheckoutSnapshotter::VOLUME)->folder('copy')->readOnlyAt('/project');

        $this->assertSame([self::IMAGE], $this->docker->fetchedImages);
        $this->assertSame(CheckRunState::Findings, $report->state);
        $this->assertSame(['long-word'], array_column($report->findings, 'rule'));

        $this->assertSame(self::IMAGE, $start->image);
        $this->assertSame(['check', '/project'], $start->command);
        $this->assertTrue($start->isIsolated && $start->isOffline && $start->limit->isDefined());
        $this->assertSame('10001:10001', $start->user->get());
        $this->assertSame(['XDG_CACHE_HOME=/cache', 'REPORT=/data/report.json'], $start->environmentEntries());

        $this->assertEquals([
            $copy,
            PluginMemoryVolume::of(self::PROJECT)->mountAt('/cache', false),
            self::data()->mountAt('/data', false),
        ], $start->mounts);
    }

    #[TestWith([1, 1])]
    #[TestWith([4, 2])]
    #[TestWith([8, 4])]
    public function test_a_scan_can_use_half_of_the_processors(int $processors, int $allowed): void
    {
        $this->writeMachine(8, 8, $processors);

        $this->report();

        $scan = $this->scan();
        $hostConfig = ContainerConfigData::fromStart($scan)->toArray()['HostConfig'];

        $this->assertSame($allowed * 1_000_000_000, $hostConfig['NanoCpus']);
        $this->assertSame(128, $hostConfig['CpuShares']);
        $this->assertSame(1, $this->docker->capacityReads);
    }

    #[TestWith([false, true])]
    #[TestWith([true, false])]
    #[TestWith([false, false])]
    public function test_a_scan_keeps_the_earlier_limit_when_docker_cannot_make_it_give_way(
        bool $shares,
        bool $quota,
    ): void {
        $this->writeMachine(8, 8, 8);
        $this->docker->hasCpuShares = $shares;
        $this->docker->hasCpuQuota = $quota;

        $this->report();

        $hostConfig = ContainerConfigData::fromStart($this->scan())->toArray()['HostConfig'];

        $this->assertLessThanOrEqual(2_000_000_000, $hostConfig['NanoCpus']);
        $this->assertArrayNotHasKey('CpuShares', $hostConfig);
    }

    #[TestWith(["reach\tproject\n", []])]
    #[TestWith(["reach\tchanges\nchange\t M\ta.md\n", ['--changes=/project/.journal-changes.json']])]
    public function test_only_a_check_of_changes_is_given_the_list_of_files(string $printed, array $changes): void
    {
        $snapshot = CheckoutSnapshot::fromPrinted('copy', "head\tabc\n{$printed}file\tf00\t3\ta.md\nresult\tcaptured\n");
        $checkImage = CheckImage::declared(self::IMAGE, ['check', '{project}', '--changes={changes}', '--progress']);

        $this->app->make(CheckImageRunner::class)->reportOn(
            self::PROJECT,
            self::data(),
            $checkImage,
            $snapshot,
            FilesToCheck::every(),
            static fn (): bool => true,
        );

        $start = $this->scan();

        $this->assertSame(['check', '/project', ...$changes, '--progress'], $start->command);
    }

    public function test_an_image_that_cannot_be_fetched_and_a_check_that_breaks_are_named_as_the_reason(): void
    {
        $this->docker->exitCode = 1;

        $this->assertSame('checker-failed', $this->report()->reason()->get());

        $this->docker->holdsFetchedImages = false;

        $this->assertSame('image-unavailable', $this->report()->reason()->get());
    }

    public function test_a_volume_is_made_the_plugins_users_once_and_never_at_each_run(): void
    {
        $this->docker->volumes = [
            new VolumeInspection(PluginMemoryVolume::of(self::PROJECT)->name, '2026-12-30T10:00:00Z'),
            new VolumeInspection(self::data()->name, '2026-12-30T10:00:00Z'),
        ];

        $this->report();

        $this->assertSame(
            ['journal-plugin-kept', 'journal-plugin-kept', self::IMAGE],
            array_column($this->docker->startedContainers, 'image'),
        );

        $this->report();

        $this->assertCount(4, $this->docker->startedContainers);

        $this->docker->volumes[1] = new VolumeInspection(self::data()->name, '2026-12-30T11:00:00Z');

        $this->report();

        $this->assertCount(6, $this->docker->startedContainers);
    }

    public function test_a_scanner_that_ends_on_an_error_gives_its_last_line_as_the_reason(): void
    {
        $this->docker->exitCode = 1;
        $this->docker->errors = "Judging by 150 rules\nopen /data/report.json: permission denied\n";

        $this->assertSame('open /data/report.json: permission denied', $this->report()->reason()->get());
    }

    #[TestWith(["Reading\n\e]9;4;1;50\x07\n"])]
    #[TestWith(["Scanned 25%\nScanned 50%\n"])]
    public function test_what_the_image_prints_as_errors_says_how_far_it_is(string $printed): void
    {
        $this->docker->isStillRunning = true;
        $this->docker->errors = $printed;

        $said = [];

        $this->report(static function (int $scanned, int $total) use (&$said): bool {
            $said[] = [$scanned, $total];

            return false;
        });

        $this->assertSame([[1, 2]], $said);
    }

    /**
     * @param  string  $printed
     * @param  list<array{string, int}>  $steps
     * @param  list<array{int, int}>  $files
     */
    #[TestWith(["Reading 2 files\n\e]9;4;3;0\x07\n", [['reading', 0]], [[0, 2]]])]
    #[TestWith(["Reading 2 files\n\e]9;4;1;20\x07\n", [['reading', 40]], [[0, 2]]])]
    #[TestWith(["Reading 2 files\nJudging by 150 rules\n\e]9;4;1;70\x07\n", [['judging', 0]], [[2, 2]]])]
    public function test_a_scan_that_names_its_stages_says_whether_it_reads_or_judges(
        string $printed,
        array $steps,
        array $files,
    ): void {
        $this->docker->isStillRunning = true;
        $this->docker->errors = $printed;

        $said = [];
        $stages = [];

        $this->report(static function (int $scanned, int $total, Option $step = new None()) use (&$said, &$stages): bool {
            $said[] = [$scanned, $total];

            foreach ($step as $now) {
                $stages[] = [$now->stage->value, $now->percentage];
            }

            return false;
        });

        $this->assertSame($steps, $stages);
        $this->assertSame($files, $said);
    }

    public function test_an_image_that_names_a_search_finds_the_folders_of_the_project(): void
    {
        $this->docker->output = '{"paths": ["app"], "exclude": ["**/tests"]}';

        $folders = $this->foldersFound()->get();

        $this->assertSame([['app'], ['**/tests']], [$folders->checked, $folders->leftOut]);
        $this->assertSame(['folders', '/project'], $this->docker->startedContainers[0]->command);
        $this->assertTrue($this->docker->startedContainers[0]->isOffline);
        $this->assertSame('10001:10001', $this->docker->startedContainers[0]->user->get());
    }

    public function test_a_search_that_breaks_or_prints_something_else_finds_nothing(): void
    {
        $this->docker->output = 'Nothing to read';

        $this->assertTrue($this->foldersFound()->isEmpty());

        $this->docker->output = '{"paths": ["app"], "exclude": []}';
        $this->docker->exitCode = 1;

        $this->assertTrue($this->foldersFound()->isEmpty());
    }

    #[TestWith([self::IMAGE, []])]
    #[TestWith([self::IMAGE, ['check', 3]])]
    #[TestWith([self::IMAGE."\n", ['check']])]
    #[TestWith([self::IMAGE, 'check /project'])]
    #[TestWith(['ghcr.io/someone/checker:latest', ['check']])]
    #[TestWith(['ghcr.io/someone/checker@sha256:0123', ['check']])]
    public function test_a_tag_and_a_command_of_another_shape_are_refused(string $image, mixed $command): void
    {
        $this->expectException(PluginRefused::class);

        CheckImage::declared($image, $command);
    }

    /**
     * The container the image's scan ran in.
     */
    private function scan(): ContainerStart
    {
        return array_find(
            $this->docker->startedContainers,
            static fn (ContainerStart $start): bool => $start->image === self::IMAGE,
        );
    }

    /**
     * What the image reports on a project with one text.
     */
    private function report(Closure|null $advance = null): CheckReport
    {
        $checkImage = CheckImage::declared(self::IMAGE, ['check', '{project}']);
        $advance ??= static fn (): bool => true;

        return $this->app->make(CheckImageRunner::class)
            ->reportOn(self::PROJECT, self::data(), $checkImage, self::snapshot(), FilesToCheck::every(), $advance);
    }

    /**
     * The folders the image finds in the same project, by the search its manifest names.
     *
     * @return Option<ProjectFolders>
     */
    private function foldersFound(): Option
    {
        $manifest = PluginManifest::of([
            'key' => 'words',
            'version' => '1.0.0',
            'manifestVersion' => 1,
            'protocolVersion' => 1,
            'permissions' => ['project.read', 'checks.run', 'checks.run-image'],
            'files' => [],
            'checker' => [
                'image' => self::IMAGE,
                'command' => ['check', '{project}'],
                'detect' => ['folders', '{project}'],
            ],
        ]);

        return $this->app->make(ReleaseChecker::class)
            ->foldersIn($manifest, self::snapshot(), CheckTrigger::Manual);
    }

    /**
     * @return MountSource
     */
    private static function data(): MountSource
    {
        return PluginDataVolume::of(self::PROJECT, 'words');
    }

    /**
     * @return CheckoutSnapshot
     */
    private static function snapshot(): CheckoutSnapshot
    {
        return CheckoutSnapshot::fromPrinted('copy', "head\tabc\nfile\tf00\t3\ta.md\nfile\tf01\t3\tb.md\nresult\tcaptured\n");
    }
}
