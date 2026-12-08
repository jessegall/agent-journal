<?php

declare(strict_types=1);

namespace Tests\Docker;

use App\Accounts\AccountLoginService;
use App\Docker\Dtos\Mount;
use App\Drivers\AgentContainerService;
use App\Drivers\Dtos\AgentRun;
use App\Projects\Dtos\ProjectExport;
use App\Projects\Dtos\ProjectMountConfiguration;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\Docker\Fixtures\TestDriver;
use Tests\Docker\Fixtures\TestSignIn;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Starting an agent through its driver: the driver's command runs, its account's login is mounted where the program
 * reads it, its home is a volume of its own driver, and its hook script reaches the journal at the address the container
 * is given; an agent in several projects works in its main one with every project mounted and each .journal masked.
 */
#[TimeLimit(seconds: 600, reason: 'A first start builds the driver image; later starts reuse its cache.')]
final class AgentContainerServiceTest extends DockerTestCase
{
    private const string PROMPT = 'journal-test-prompt';

    private const string LOGIN = 'journal-test-login';

    private const string SKILL = 'journal-test-skill';

    private const string CHECKOUT = '.journal/worktrees/environment-1/agent-1';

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
        $session = $this->newSessionId(['journal' => self::SKILL]);

        $container = $this->app->make(AgentContainerService::class)->start(
            $driver,
            new AgentRun(
                'test-model',
                'low',
                self::PROMPT,
                $this->account,
                $agentId,
                false,
                $session,
            ),
            'turn-'.Str::lower(Str::random(8)),
            'journal-docker-test-'.Str::lower(Str::random(8)),
            'no-session',
            [],
        );
        $this->started($container);

        $this->assertSame(self::REFUSED_BY_THE_JOURNAL, $this->exitCodeOf($container));
        $this->assertStringContainsString(self::PROMPT.self::LOGIN.self::SKILL, $this->logsOf($container));
        $this->assertSame(["journal-agent-home-{$agentId}-{$driver->key()}"], $this->homeVolumesOf($agentId));
        $temporary = new Mount("journal-tmp-{$session}", '/tmp', false);
        $this->assertTrue(array_any($this->inspect($container)['Mounts'], $temporary->isReportedAs(...)));
    }

    #[Test]
    public function an_agent_in_three_projects_works_in_its_main_one_with_each_mounted_and_its_journal_folders_masked(): void
    {
        $this->account = 'test-'.Str::lower(Str::random(8));
        $this->app->make(AccountLoginService::class)->write($this->account, new TestSignIn(), self::LOGIN);
        $folder = '/tmp/journal-test-projects-'.Str::lower(Str::random(8));
        $this->asRoot($this->folderMaking($folder));
        $projects = [
            $this->projectIn($folder, 'orchard', true)->inCheckout(self::CHECKOUT),
            $this->projectIn($folder, 'books', true)->inCheckout(self::CHECKOUT),
            $this->projectIn($folder, 'notes', false),
        ];
        $session = $this->newSessionId();
        $run = new AgentRun('test-model', 'low', self::PROMPT, $this->account, $this->newAgentId(), false, $session);
        $turn = 'turn-'.Str::lower(Str::random(8));
        $name = 'journal-docker-test-'.Str::lower(Str::random(8));
        $driver = $this->app->make(TestDriver::class);

        $container = $this->app->make(AgentContainerService::class)->start($driver, $run, $turn, $name, 'no-session', $projects);
        $this->started($container);
        $this->exitCodeOf($container);
        $this->asRoot("rm -rf {$folder}");

        $inspected = $this->inspect($container);
        $this->assertSame('/projects/orchard', $inspected['Config']['WorkingDir']);
        $this->assertSame([], $this->unreportedOf($projects, $inspected['Mounts']));
    }

    /**
     * The shell line that makes the three project folders: two repositories each with the agent's checkout, and a
     * plain folder, every one holding its .journal folder.
     */
    private function folderMaking(string $folder): string
    {
        $checkouts = "{$folder}/orchard/".self::CHECKOUT."/.journal {$folder}/books/".self::CHECKOUT.'/.journal';

        return "mkdir -p {$folder}/orchard/.git {$folder}/books/.git {$checkouts} {$folder}/notes/.journal";
    }

    private function projectIn(string $folder, string $name, bool $isWritable): ProjectMountConfiguration
    {
        $export = new ProjectExport((string) Str::ulid(), "/home/owner/{$name}", "{$folder}/{$name}");

        return new ProjectMountConfiguration((string) Str::ulid(), $export, "/projects/{$name}", $isWritable);
    }

    /**
     * The mounts of the projects that Docker does not report on the container.
     *
     * @param  list<ProjectMountConfiguration>  $projects
     * @param  list<array<string, mixed>>  $reported
     * @return list<Mount>
     */
    private function unreportedOf(array $projects, array $reported): array
    {
        $unreported = [];

        foreach ($projects as $project) {
            foreach ($project->mounts() as $mount) {
                if (! array_any($reported, $mount->isReportedAs(...))) {
                    $unreported[] = $mount;
                }
            }
        }

        return $unreported;
    }
}
