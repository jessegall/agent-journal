<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Sessions\Dto\SourceImage;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Carbon\CarbonImmutable;
use Domain\Toolkits\Data\ProgramProbeData;
use Domain\Toolkits\Dto\AvailableProgram;
use Domain\Toolkits\Dto\BuildWork;
use Domain\Toolkits\Enums\ProbeStatus;
use Domain\Toolkits\Images\ToolkitProbeRunner;
use Override;
use Tests\Drivers\SeenDocker;

#[Tests(ToolkitProbeRunner::class)]
final class ToolkitProbeRunnerTest extends EngineTestCase
{
    private SeenDocker $docker;

    /**
     * @return void
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->docker = new SeenDocker();

        $this->app->instance(DockerService::class, $this->docker);
    }

    public function test_each_program_runs_alone_in_a_container_without_network_files_or_values(): void
    {
        $this->docker->output = "/opt/exports/rg\nripgrep 14.1.1\n";

        $probes = $this->probesWithin(60);

        $this->assertSame(['driver:claude', 'rg:rg', 'fd:fd'], array_column($probes, 'key'));
        $this->assertSame([true, false, false], array_column($probes, 'isEssential'));
        $this->assertSame('/opt/exports/rg', $probes[1]->resolvedPath->get());
        $this->assertSame('ripgrep 14.1.1', $probes[1]->tail->get());

        $start = $this->docker->startedContainers[1];

        $this->assertSame('sha256:made', $start->image);
        $this->assertSame(['rg', '/opt/programs/search-tools/bin/rg', '--version'], array_slice($start->command, 1));
        $this->assertTrue($start->isOffline);
        $this->assertSame([], $start->mounts);
        $this->assertTrue($start->environment->isEmpty());
        $this->assertCount(3, $this->docker->removedContainers);
    }

    public function test_a_program_that_does_not_run_fails_alone_with_what_it_printed(): void
    {
        $this->docker->containerExitCodes = [
            0,
            0,
            127,
        ];

        $this->docker->containerOutputs = [
            "/usr/local/bin/claude\n",
            "/opt/exports/rg\n",
            "/opt/exports/fd\nfd: cannot open shared object file\n",
        ];

        $probes = $this->probesWithin(60);

        $this->assertSame([
            ProbeStatus::Passed,
            ProbeStatus::Passed,
            ProbeStatus::Failed,
        ], array_column($probes, 'status'));

        $this->assertSame('fd: cannot open shared object file', $probes[2]->tail->get());
        $this->assertSame(127, $probes[2]->exitCode->get());
    }

    public function test_a_driver_that_does_not_run_ends_the_probes(): void
    {
        $this->docker->exitCode = 1;

        $probes = $this->probesWithin(60);

        $this->assertCount(1, $probes);
        $this->assertTrue($probes[0]->isEssential);
        $this->assertTrue($probes[0]->status->is(ProbeStatus::Failed));
    }

    public function test_a_program_that_was_killed_or_ran_out_of_time_is_interrupted_and_never_failed(): void
    {
        $this->docker->containerExitCodes = [
            0,
            137,
            0,
        ];

        $this->assertTrue($this->probesWithin(60)[1]->status->is(ProbeStatus::Interrupted));

        $this->docker->isStillRunning = true;

        $this->assertTrue($this->probesWithin(60)[0]->status->is(ProbeStatus::Interrupted));
    }

    public function test_nothing_is_started_once_the_time_of_the_build_is_up(): void
    {
        $probes = $this->probesWithin(0);

        $this->assertTrue($probes[0]->status->is(ProbeStatus::NotRun));
        $this->assertSame([], $this->docker->startedContainers);
    }

    /**
     * The checks of an image with ripgrep and fd, with the seconds left for them.
     *
     * @param  int  $seconds
     * @return list<ProgramProbeData>
     */
    private function probesWithin(int $seconds): array
    {
        $image = SourceImage::from([
            'key' => 'final',
            'reference' => 'journal-toolkit-image:made',
            'folder' => '/',
            'digest' => 'sha256:made',
        ]);

        $work = BuildWork::from([
            'buildId' => 'build-1',
            'number' => 1,
            'secret' => 'secret',
            'release' => 'release',
            'provider' => 'claude',
            'platform' => 'linux/arm64',
            'steps' => [],
            'exports' => [],
            'programs' => [
                $this->program('rg'),
                $this->program('fd'),
            ],
            'baseCommands' => [],
            'deadline' => CarbonImmutable::now()->addSeconds($seconds),
        ]);

        return iterator_to_array($this->app->make(ToolkitProbeRunner::class)->verify($image, $work, 'claude'), false);
    }

    /**
     * A search program of the name.
     */
    private function program(string $name): AvailableProgram
    {
        return AvailableProgram::ofTool($name, $name, "/opt/programs/search-tools/bin/{$name}", ['--version'], true);
    }
}
