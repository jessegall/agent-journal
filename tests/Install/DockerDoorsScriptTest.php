<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Support\Facades\File;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordedDocker;

#[TestSubject('scripts/lib/docker-doors.sh')]
final class DockerDoorsScriptTest extends EngineTestCase
{
    use RunsOrbStack;

    private const string LOOK = 'info --format {{.OperatingSystem}}';

    private RecordedDocker $docker;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->docker = RecordedDocker::fromFile(base_path('tests/Recordings/Docker/machine-network.json'));
        $this->beforeApplicationDestroyed($this->docker->stop(...));
    }

    public function test_linux_opens_its_doors_without_asking_docker(): void
    {
        $this->docker->addExecutable('uname', "#!/bin/sh\necho Linux\n");

        $this->assertSame('open', $this->answer());
        $this->assertSame([], $this->docker->calls());
    }

    #[TestWith(['2.2.5', 'closed'])]
    #[TestWith(['1.11.3', 'closed'])]
    #[TestWith(['', 'closed'])]
    #[TestWith(['newest', 'closed'])]
    #[TestWith(['2.3.0', 'open'])]
    #[TestWith(['2.10.0', 'open'])]
    #[TestWith(['3.0.0', 'open'])]
    public function test_only_an_orbstack_from_2_3_on_opens_a_door(string $version, string $answer): void
    {
        $this->runOrbStack($this->docker, $version);

        $this->assertSame($answer, $this->answer());
    }

    #[TestWith(['Docker Desktop', 'open'])]
    #[TestWith(['Ubuntu 24.04.3 LTS', 'closed'])]
    public function test_another_app_opens_a_door_only_when_it_is_known_to_be_safe(string $app, string $answer): void
    {
        $this->runOnMac($this->docker, $app);

        $this->assertSame($answer, $this->answer());
    }

    public function test_a_docker_that_does_not_answer_is_asked_again_the_next_time(): void
    {
        $this->runOnMac($this->docker, '');

        $this->assertSame('silent', $this->answer());
        $this->assertSame('silent', $this->answer());
        $this->assertSame([self::LOOK, self::LOOK], $this->docker->calls());
    }

    public function test_docker_is_asked_once_until_its_app_starts_anew(): void
    {
        $this->runOrbStack($this->docker, '2.3.0');
        $this->answer();
        $this->answer();

        $this->assertSame([self::LOOK], $this->docker->calls());

        $this->runOrbStack($this->docker, '2.2.5');

        $this->assertSame('closed', $this->answer());
    }

    public function test_a_no_is_asked_again_after_ten_minutes(): void
    {
        $this->runOrbStack($this->docker, '2.2.5');
        $this->answer();
        $this->answer();

        $this->assertSame([self::LOOK], $this->docker->calls());

        $kept = $this->docker->home.'/.update/docker-doors';
        [$mark, $answer] = explode(' ', File::get($kept));
        $asked = time() - 601;
        File::put($kept, "{$mark} {$answer} {$asked}\n");
        $this->answer();

        $this->assertSame([self::LOOK, self::LOOK], $this->docker->calls());
    }

    /**
     * What the host makes of its Docker.
     */
    private function answer(): string
    {
        $run = $this->docker->run(base_path('tests/Fixtures/Install/docker-doors.sh'), ['RELEASE' => base_path()]);

        $this->assertSame(0, $run->exitCode, $run->errorOutput);

        return trim($run->output);
    }
}
