<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Support;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\MountSource;
use Domain\Plugins\Dto\CheckImage;
use Domain\Plugins\Dto\CheckoutSnapshot;
use Domain\Plugins\Dto\CheckReport;
use Domain\Plugins\Dto\FilesToCheck;
use Domain\Plugins\Enums\CheckRunState;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Support\CheckImageRunner;
use Domain\Plugins\Support\CheckoutSnapshotter;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(CheckImageRunner::class)]
final class CheckImageRunnerTest extends EngineTestCase
{
    private const string IMAGE = 'ghcr.io/someone/checker@sha256:'
        .'0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef';

    private const array REPORT = [
        'version' => 1,
        'checker' => '1.0.0',
        'revision' => 'abc',
        'complete' => true,
        'rules' => ['checked' => ['long-word'], 'skipped' => []],
        'files' => ['checked' => ['a.md'], 'unchecked' => []],
        'findings' => [['rule' => 'long-word', 'path' => 'a.md', 'line' => 3, 'text' => 'Too long']],
    ];

    private SeenDocker $docker;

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
        $this->assertSame([], $start->environmentEntries());
        $this->assertEquals([$copy], $start->mounts);
    }

    public function test_an_image_that_cannot_be_fetched_and_a_check_that_breaks_are_named_as_the_reason(): void
    {
        $this->docker->exitCode = 1;

        $this->assertSame('checker-failed', $this->report()->reason()->get());

        $this->docker->holdsFetchedImages = false;

        $this->assertSame('image-unavailable', $this->report()->reason()->get());
    }

    #[TestWith(['ghcr.io/someone/checker:latest', ['check']])]
    #[TestWith(['ghcr.io/someone/checker@sha256:0123', ['check']])]
    #[TestWith([self::IMAGE."\n", ['check']])]
    #[TestWith([self::IMAGE, []])]
    #[TestWith([self::IMAGE, 'check /project'])]
    #[TestWith([self::IMAGE, ['check', 3]])]
    public function test_a_tag_and_a_command_of_another_shape_are_refused(string $image, mixed $command): void
    {
        $this->expectException(PluginRefused::class);

        CheckImage::declared($image, $command);
    }

    /**
     * What the image reports on a project with one text.
     */
    private function report(): CheckReport
    {
        $checkImage = CheckImage::declared(self::IMAGE, ['check', '{project}']);
        $snapshot = CheckoutSnapshot::fromPrinted('copy', "head\tabc\nfile\tf00\t3\ta.md\nresult\tcaptured\n");

        return $this->app->make(CheckImageRunner::class)
            ->reportOn($checkImage, $snapshot, FilesToCheck::every(), static fn (): bool => true);
    }
}
