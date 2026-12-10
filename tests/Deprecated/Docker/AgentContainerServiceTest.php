<?php

declare(strict_types=1);

namespace Tests\Deprecated\Docker;

use App\Deprecated\Accounts\AccountLoginService;
use App\Engine\Docker\Dtos\Mount;
use App\Deprecated\Drivers\Dtos\AgentRun;
use App\Deprecated\Drivers\Dtos\DriverContext;
use App\Deprecated\Projects\Dtos\ProjectExport;
use App\Deprecated\Projects\Dtos\ProjectMountConfiguration;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\Deprecated\Docker\Fixtures\TestDriver;
use Tests\Deprecated\Docker\Fixtures\TestSignIn;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;
use Tests\Deprecated\Docker\DockerTestCase;

/**
 * Starting a generation of an agent's driver: its provider answers on the generation's socket, its account's login and
 * its session's skills are mounted where the program reads them, and its home is a volume of its own driver; an agent
 * in several projects works in its main one with every project mounted and each .journal masked.
 */
#[TimeLimit(seconds: 600, reason: 'A first start builds the driver image; later starts reuse its cache.')]
final class AgentContainerServiceTest extends DockerTestCase
{
    private const string LOGIN = 'journal-test-login';

    private const string SKILL = 'journal-test-skill';

    private const string CHECKOUT = '.journal/worktrees/environment-1/agent-1';

    private string $account;

    protected function tearDown(): void
    {
        $this->app->make(AccountLoginService::class)->remove($this->account);

        parent::tearDown();
    }

    #[Test]
    public function the_agent_runs_with_its_accounts_login_and_its_sessions_skills_in_its_driver_home_and_session_temporary_folder(): void
    {
        $this->account = 'test-'.Str::lower(Str::random(8));
        $this->app->make(AccountLoginService::class)->write($this->account, new TestSignIn(), self::LOGIN);
        $driver = $this->app->make(TestDriver::class);
        $agentId = $this->newAgentId();
        $session = $this->newSessionId(['journal' => self::SKILL]);
        $run = new AgentRun($this->account, $agentId, $session);
        $context = new DriverContext($session, 'generation-1', 'provider-session', false, 'test-model', 'low');

        $container = $this->startedGeneration($driver, $run, $context);
        [$stdio, $providerSession] = $this->opened($driver, $run, $context);
        $reply = $this->replyOf($driver, $stdio, $context, 'Show the login');

        $this->assertSame(TestDriver::KEY, $providerSession);
        $this->assertSame(self::LOGIN.self::SKILL, $reply);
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
        $run = new AgentRun($this->account, $this->newAgentId(), $session);
        $context = new DriverContext($session, 'generation-1', 'provider-session', false, 'test-model', 'low');
        $driver = $this->app->make(TestDriver::class);

        $container = $this->startedGeneration($driver, $run, $context, $projects);
        $inspected = $this->inspect($container);
        $this->asRoot("rm -rf {$folder}");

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
