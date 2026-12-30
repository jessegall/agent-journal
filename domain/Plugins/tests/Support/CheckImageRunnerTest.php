<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Support;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\MountSource;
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
use Domain\Plugins\Support\ReleaseChecker;
use Domain\Plugins\Support\WholeProjectChecker;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CheckImageRunner::class)]
final class CheckImageRunnerTest extends EngineTestCase
{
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
        $start = $this->docker->startedContainers[0];
        $copy = MountSource::of(CheckoutSnapshotter::VOLUME)->folder('copy')->readOnlyAt('/project');

        $this->assertSame([self::IMAGE], $this->docker->fetchedImages);
        $this->assertSame(CheckRunState::Findings, $report->state);
        $this->assertSame(['long-word'], array_column($report->findings, 'rule'));

        $this->assertSame(self::IMAGE, $start->image);
        $this->assertSame(['check', '/project'], $start->command);
        $this->assertTrue($start->isIsolated && $start->isOffline && $start->limit->isDefined());
        $this->assertSame(['XDG_CACHE_HOME=/cache', 'REPORT=/data/report.json'], $start->environmentEntries());

        $this->assertEquals([
            $copy,
            WholeProjectChecker::memoryOf(self::PROJECT)->mountAt('/cache', false),
            self::data()->mountAt('/data', false),
        ], $start->mounts);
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

        $start = array_find($this->docker->startedContainers, static fn ($start): bool => ($start->command[0] ?? '') === 'check');

        $this->assertSame(['check', '/project', ...$changes, '--progress'], $start->command);
    }

    public function test_an_image_that_cannot_be_fetched_and_a_check_that_breaks_are_named_as_the_reason(): void
    {
        $this->docker->exitCode = 1;

        $this->assertSame('checker-failed', $this->report()->reason()->get());

        $this->docker->holdsFetchedImages = false;

        $this->assertSame('image-unavailable', $this->report()->reason()->get());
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

    public function test_an_image_that_names_a_search_finds_the_folders_of_the_project(): void
    {
        $this->docker->output = '{"paths": ["app"], "exclude": ["**/tests"]}';

        $folders = $this->foldersFound()->get();

        $this->assertSame([['app'], ['**/tests']], [$folders->checked, $folders->leftOut]);
        $this->assertSame(['folders', '/project'], $this->docker->startedContainers[0]->command);
        $this->assertTrue($this->docker->startedContainers[0]->isOffline);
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
