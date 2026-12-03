<?php

declare(strict_types=1);

namespace Tests\Docker;

use App\Accounts\AccountLoginService;
use App\Drivers\AgentContainerService;
use App\Drivers\Dtos\AgentRun;
use Illuminate\Support\Str;
use PhpOption\None;
use PHPUnit\Framework\Attributes\Test;
use Tests\Docker\Fixtures\TestDriver;
use Tests\Docker\Fixtures\TestSignIn;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Starting an agent through its driver: the driver's command runs, its account's login is mounted where the program
 * reads it, its home is a volume of its own driver, and its hook script reaches the journal at the address the container
 * is given.
 */
#[TimeLimit(seconds: 600, reason: 'A first start builds the driver image; later starts reuse its cache.')]
final class AgentContainerServiceTest extends DockerTestCase
{
    private const string PROMPT = 'journal-test-prompt';

    private const string LOGIN = 'journal-test-login';

    private const string SKILL = 'journal-test-skill';

    /**
     * The hook's exit when the journal refuses a moment other than a tool call: the agent has no session yet, so its
     * token is refused, and the hook fails without blocking.
     */
    private const int REFUSED_BY_THE_JOURNAL = 1;

    private string $account;

    protected function tearDown(): void
    {
        $this->app->make(AccountLoginService::class)->remove($this->account);

        parent::tearDown();
    }

    #[Test]
    public function the_agent_runs_with_its_accounts_login_and_its_sessions_skills_and_its_hook_reaches_the_journal(): void
    {
        $this->account = 'test-'.Str::lower(Str::random(8));
        $this->app->make(AccountLoginService::class)->write($this->account, new TestSignIn(), self::LOGIN);

        $driver = $this->app->make(TestDriver::class);
        $agentId = $this->newAgentId();

        $container = $this->app->make(AgentContainerService::class)->start(
            $driver,
            new AgentRun(
                'test-model',
                'low',
                self::PROMPT,
                $this->account,
                $agentId,
                false,
                $this->newSessionId(['journal' => self::SKILL]),
            ),
            'turn-'.Str::lower(Str::random(8)),
            'journal-docker-test-'.Str::lower(Str::random(8)),
            'no-session',
            None::create(),
        );
        $this->started($container);

        $this->assertSame(self::REFUSED_BY_THE_JOURNAL, $this->exitCodeOf($container));
        $this->assertStringContainsString(self::PROMPT.self::LOGIN.self::SKILL, $this->logsOf($container));
        $this->assertSame(["journal-agent-home-{$agentId}-{$driver->key()}"], $this->homeVolumesOf($agentId));
    }
}
