<?php

declare(strict_types=1);

namespace Tests\Docker;

use App\Drivers\AgentContainerService;
use App\Drivers\Values\AgentRun;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\Docker\Fixtures\TestDriver;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Starting an agent through its driver: the driver's command runs with its environment, and its hook script reaches
 * the journal at the address the container is given.
 */
#[TimeLimit(seconds: 600, reason: 'A first start builds the driver image; later starts reuse its cache.')]
final class AgentContainerServiceTest extends DockerTestCase
{
    private const string PROMPT = 'journal-test-prompt';

    /**
     * The exit code of curl when the journal refuses the call: the agent has no session yet, so its token is refused.
     */
    private const int REFUSED_BY_THE_JOURNAL = 22;

    #[Test]
    public function the_agent_runs_its_drivers_command_and_its_hook_reaches_the_journal(): void
    {
        $container = $this->app->make(AgentContainerService::class)->start(
            new TestDriver(),
            new AgentRun('test-model', 'low', self::PROMPT, 'no-credential'),
            'journal-docker-test-'.Str::lower(Str::random(8)),
            'no-session',
        );
        $this->started($container);

        $this->assertSame(self::REFUSED_BY_THE_JOURNAL, $this->exitCodeOf($container));
        $this->assertStringContainsString(self::PROMPT, $this->logsOf($container));
    }
}
