<?php

declare(strict_types=1);

namespace Tests\Docker;

use App\Drivers\AgentContainerService;
use App\Drivers\Values\AgentRun;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\Docker\Fixtures\TestDriver;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Starting an agent through its driver: the driver's command runs, its account's login is mounted where the program
 * reads it, and its hook script reaches the journal at the address the container is given.
 */
#[TimeLimit(seconds: 600, reason: 'A first start builds the driver image; later starts reuse its cache.')]
final class AgentContainerServiceTest extends DockerTestCase
{
    private const string PROMPT = 'journal-test-prompt';

    private const string LOGIN = 'journal-test-login';

    /**
     * The exit code of curl when the journal refuses the call: the agent has no session yet, so its token is refused.
     */
    private const int REFUSED_BY_THE_JOURNAL = 22;

    private string $account;

    protected function tearDown(): void
    {
        $this->app->make(Filesystem::class)->deleteDirectory($this->accountFolder());

        parent::tearDown();
    }

    #[Test]
    public function the_agent_runs_with_its_accounts_login_and_its_hook_reaches_the_journal(): void
    {
        $this->account = 'test-'.Str::lower(Str::random(8));
        $this->writeLogin(self::LOGIN);

        $container = $this->app->make(AgentContainerService::class)->start(
            new TestDriver(),
            new AgentRun('test-model', 'low', self::PROMPT, $this->account),
            'journal-docker-test-'.Str::lower(Str::random(8)),
            'no-session',
        );
        $this->started($container);

        $this->assertSame(self::REFUSED_BY_THE_JOURNAL, $this->exitCodeOf($container));
        $this->assertStringContainsString(self::PROMPT.self::LOGIN, $this->logsOf($container));
    }

    /**
     * Writes the account's login file as the accounts service keeps it: owned by the agent's user, readable by it alone.
     */
    private function writeLogin(string $login): void
    {
        $files = $this->app->make(Filesystem::class);
        $file = $this->accountFolder().'/'.basename(new TestDriver()->credentialsFile());
        $files->ensureDirectoryExists($this->accountFolder());
        $files->put($file, $login);
        chown($file, self::AGENT_USER);
        chmod($file, 0600);
    }

    private function accountFolder(): string
    {
        return config('journal.docker.accounts_root').'/'.$this->account;
    }
}
