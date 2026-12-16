<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Sessions\Dto\ImagePart;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Carbon\CarbonImmutable;
use Domain\Toolkits\Data\ProgramCheckData;
use Domain\Toolkits\Dto\AvailableProgram;
use Domain\Toolkits\Dto\BuildWork;
use Domain\Toolkits\Enums\CheckStatus;
use Domain\Toolkits\Images\ToolkitProgramChecks;
use Tests\Drivers\SeenDocker;

#[Tests(ToolkitProgramChecks::class)]
final class ToolkitProgramChecksTest extends EngineTestCase
{
    private SeenDocker $docker;

    /**
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->docker = new SeenDocker();

        $this->app->instance(DockerService::class, $this->docker);
    }

    public function test_each_program_runs_alone_in_a_container_without_network_files_or_values(): void
    {
        $this->docker->output = "/opt/exports/rg\nripgrep 14.1.1\n";

        $checks = $this->checksWithin(60);

        $this->assertSame(['driver:claude', 'rg:rg', 'fd:fd'], array_column($checks, 'key'));
        $this->assertSame([true, false, false], array_column($checks, 'essential'));
        $this->assertSame('/opt/exports/rg', $checks[1]->resolvedPath->get());
        $this->assertSame('ripgrep 14.1.1', $checks[1]->tail);

        $start = $this->docker->startedContainers[1];

        $this->assertSame('sha256:made', $start->image);
        $this->assertSame(['rg', '/opt/programs/search-tools/bin/rg', '--version'], array_slice($start->command, 1));
        $this->assertTrue($start->isOffline);
        $this->assertSame([], $start->mounts);
        $this->assertSame([], $start->environment);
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

        $checks = $this->checksWithin(60);

        $this->assertSame([
            CheckStatus::Passed,
            CheckStatus::Passed,
            CheckStatus::Failed,
        ], array_column($checks, 'status'));

        $this->assertSame('fd: cannot open shared object file', $checks[2]->tail);
        $this->assertSame(127, $checks[2]->exitCode->get());
    }

    public function test_a_driver_that_does_not_run_ends_the_checks(): void
    {
        $this->docker->exitCode = 1;

        $checks = $this->checksWithin(60);

        $this->assertCount(1, $checks);
        $this->assertTrue($checks[0]->essential);
        $this->assertTrue($checks[0]->status->is(CheckStatus::Failed));
    }

    public function test_a_program_that_was_killed_or_ran_out_of_time_is_interrupted_and_never_failed(): void
    {
        $this->docker->containerExitCodes = [
            0,
            137,
            0,
        ];

        $this->assertTrue($this->checksWithin(60)[1]->status->is(CheckStatus::Interrupted));

        $this->docker->isStillRunning = true;

        $this->assertTrue($this->checksWithin(60)[0]->status->is(CheckStatus::Interrupted));
    }

    public function test_nothing_is_started_once_the_time_of_the_build_is_up(): void
    {
        $checks = $this->checksWithin(0);

        $this->assertTrue($checks[0]->status->is(CheckStatus::NotRun));
        $this->assertSame([], $this->docker->startedContainers);
    }

    /**
     * The checks of an image with ripgrep and fd, with the seconds left for them.
     *
     * @return list<ProgramCheckData>
     */
    private function checksWithin(int $seconds): array
    {
        $image = ImagePart::from([
            'key' => 'final',
            'reference' => 'journal-toolkit-image:made',
            'directory' => '/',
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

        return iterator_to_array($this->app->make(ToolkitProgramChecks::class)->verify($image, $work, 'claude'), false);
    }

    /**
     * A search program of the name.
     */
    private function program(string $name): AvailableProgram
    {
        return AvailableProgram::ofTool($name, $name, "/opt/programs/search-tools/bin/{$name}", ['--version'], true);
    }
}
