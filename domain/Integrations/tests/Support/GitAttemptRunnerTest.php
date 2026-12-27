<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Options\Some;
use Domain\Integrations\Support\GitAttemptRunner;
use Illuminate\Http\Client\ConnectionException;
use Override;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(GitAttemptRunner::class)]
final class GitAttemptRunnerTest extends EngineTestCase
{
    private const string CONTAINER = 'journal-push-1';

    private SeenDocker $docker;

    /**
     * The one-time tokens the attempts were started with.
     *
     * @var list<string>
     */
    private array $tokens = [];

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->docker = new SeenDocker();

        $this->app->instance(DockerService::class, $this->docker);
    }

    public function test_an_attempt_that_fails_gives_its_exit_code_and_leaves_no_container(): void
    {
        $this->docker->exitCode = 5;

        $exitCode = $this->app->make(GitAttemptRunner::class)->run($this->start(...));

        $this->assertSame(5, $exitCode);
        $this->assertCount(1, $this->docker->removedContainers);
    }

    public function test_the_container_of_an_attempt_that_takes_too_long_stays_and_is_read_by_the_next_try(): void
    {
        $attempts = $this->app->make(GitAttemptRunner::class);

        $this->docker->isStillRunning = true;

        $this->assertThrows(fn (): int => $attempts->run($this->start(...)), ConnectionException::class);
        $this->assertSame([], $this->docker->removedContainers);

        $this->docker->isStillRunning = false;

        $this->docker->keepExited(self::CONTAINER, 0);

        $this->assertSame(0, $attempts->run($this->start(...), new Some(self::CONTAINER)));
        $this->assertCount(1, $this->docker->startedContainers);
        $this->assertCount(1, $this->docker->removedContainers);
    }

    public function test_an_attempt_whose_container_is_gone_starts_again_with_another_token(): void
    {
        $attempts = $this->app->make(GitAttemptRunner::class);

        $attempts->run($this->start(...));
        $attempts->run($this->start(...), new Some(self::CONTAINER));

        $this->assertCount(2, array_unique($this->tokens));
        $this->assertSame([48, 48], array_map(strlen(...), $this->tokens));
    }

    /**
     * Starts the container of an attempt and keeps the token it got.
     */
    private function start(string $token): string
    {
        $this->tokens[] = $token;

        $start = new ContainerStart(image: 'journal-git', name: self::CONTAINER, command: []);

        return $this->docker->startContainer($start)->id;
    }
}
