<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Support;

use App\Drivers\Contracts\LockedFileSource;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use Domain\Automation\Data\CheckResultData;
use Domain\Automation\Dto\BoundedCheck;
use Domain\Automation\Enums\CheckStatus;
use Domain\Automation\Support\AgentCheckRunner;
use Domain\Core\Agents\Models\Agent;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Domain\Secrets\Support\ProfileSecretGrant;
use Domain\Secrets\Tests\Support\SeedsSecrets;
use Illuminate\Support\Facades\Config;
use Mockery\MockInterface;
use Tests\Drivers\SeenDocker;
use Tests\Drivers\SeenFileSource;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;
use Tests\Support\LeavesTemporaryFolders;

#[Tests(AgentCheckRunner::class)]
final class AgentCheckRunnerTest extends EngineTestCase
{
    use LeavesTemporaryFolders;
    use SeedsProfiles;
    use SeedsSecrets;

    /**
     * The container the check ran in.
     */
    private ContainerStart $started;

    /**
     * The secrets as they stood while the container ran.
     *
     * @var list<string>
     */
    private array $files = [];

    public function test_the_secrets_of_a_check_that_was_cut_off_go_within_minutes(): void
    {
        $shared = storage_path('framework/testing/checks');

        config(['journal.accounts.driver_stdio_root' => $shared]);

        $this->assertLeftFoldersGo($shared, BoundedCheck::SECRETS_SECONDS_LIMIT, BoundedCheck::NAME_PREFIX);
    }

    public function test_a_check_runs_as_the_agent_with_its_addresses_and_secrets_and_leaves_no_file(): void
    {
        $owner = $this->actor();
        $agent = $this->ownedAgent($owner);

        $this->fakeSecrets();

        $secret = $this->savedSecret('made-up-value');

        $profile = $this->profile(['access' => [
            'addresses' => [['address' => '203.0.113.7', 'port' => 22]],
            'grants' => [ProfileSecretGrant::KEY => [$secret->id]],
        ]]);

        $this->dispatch(new AddProfileAgentCommand($profile->id, $agent->actor_id));

        $result = $this->check($owner, $agent, "login '{$secret->token()}'", 'refused made-up-value', 1);

        $this->assertSame(CheckStatus::Failing, $result->status, $result->reason);
        $this->assertSame("refused {$secret->token()}", $result->output);
        $this->assertSame('203.0.113.7:22', $this->started->annotations[ContainerStart::OPEN_ADDRESSES_ANNOTATION]);
        $this->assertStringNotContainsString('made-up-value', serialize($this->started));
        $this->assertSame('made-up-value', $this->files[0]);
        $this->assertDirectoryDoesNotExist($this->started->mounts[0]->source->get());
    }

    public function test_a_secret_the_agent_cannot_use_stops_the_check_before_it_runs(): void
    {
        $owner = $this->actor();
        $agent = $this->ownedAgent($owner);

        $this->fakeSecrets();

        $secret = $this->savedSecret('made-up-value');

        $this->mock(ShortLivedContainerRunner::class)->shouldNotReceive('answerOfStart');

        $target = RecordReference::to(Agent::class, $agent->id);
        $result = $this->domain(AgentCheckRunner::class)->run($owner, $target, "login '{$secret->token()}'");

        $this->assertSame(CheckStatus::CouldNotRun, $result->status);
        $this->assertSame(__('automation.check.reason.secret_missing'), $result->reason);
    }

    public function test_only_the_user_who_owns_the_agent_runs_a_check_as_it(): void
    {
        $owner = $this->actor();
        $agent = $this->ownedAgent($owner);
        $target = RecordReference::to(Agent::class, $agent->id);
        $runner = $this->domain(AgentCheckRunner::class);

        $this->assertTrue($runner->allows($owner, $target));
        $this->assertTrue($runner->allows($owner, RecordReference::to(Agent::class, $agent->actor_id)));
        $this->assertFalse($runner->allows($this->newActor(), $target));
        $this->assertSame([$target->toText()], array_column($runner->choices($owner, $target), 'value'));
    }

    /**
     * What the check gives when its container prints the output and ends with the code.
     */
    private function check(Actor $owner, Agent $agent, string $command, string $output, int $code): CheckResultData
    {
        Config::set('journal.accounts.driver_stdio_root', sys_get_temp_dir());

        $this->app->instance(DockerService::class, new SeenDocker());
        $this->app->instance(LockedFileSource::class, new SeenFileSource());

        $this->mock(ShortLivedContainerRunner::class, function (MockInterface $containers) use ($output, $code): void {
            $containers->shouldReceive('answerOfStart')->once()->andReturnUsing(
                function (ContainerStart $start) use ($output, $code): ContainerResult {
                    $this->started = $start;

                    $folder = $start->mounts[0]->source->get();

                    $this->files = array_map(file_get_contents(...), glob("{$folder}/secrets/*") ?: []);

                    return new ContainerResult(new Some($code), $output);
                },
            );
        });

        $target = RecordReference::to(Agent::class, $agent->id);

        return $this->domain(AgentCheckRunner::class)->run($owner, $target, $command);
    }

    /**
     * An agent of the user.
     */
    private function ownedAgent(Actor $owner): Agent
    {
        $agent = Agent::query()->where('actor_id', $this->agentActor()->actorId())->firstOrFail();

        $agent->forceFill(['owner_actor_id' => $owner->actorId()])->saveQuietly();

        return $agent;
    }
}
