<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Support;

use App\Drivers\Contracts\LockedFileSource;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\ShortLivedContainer;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use Domain\Automation\Data\CheckResultData;
use Domain\Automation\Support\AgentCheckRunner;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\Config;
use Mockery\MockInterface;
use Tests\Drivers\SeenDocker;
use Tests\Drivers\SeenFileSource;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

/**
 * Runs a check as an agent of the user, in a container that is only seen.
 *
 * @phpstan-require-extends EngineTestCase
 */
trait RunsAgentChecks
{
    use SeedsAccounts;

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

    /**
     * What the check gives when its container prints the output and ends with the code.
     */
    private function check(Actor $owner, Agent $agent, string $command, string $output, int $code): CheckResultData
    {
        Config::set('journal.accounts.driver_stdio_root', sys_get_temp_dir());

        $this->app->instance(DockerService::class, new SeenDocker());
        $this->app->instance(LockedFileSource::class, new SeenFileSource());

        $this->mock(ShortLivedContainerRunner::class, function (MockInterface $containers) use ($output, $code): void {
            $containers->shouldReceive('run')->once()->andReturnUsing(
                function (ShortLivedContainer $container) use ($output, $code): ContainerResult {
                    $this->started = $container->start;

                    $folder = $container->start->mounts[0]->source->get();

                    $this->files = array_map(file_get_contents(...), glob("{$folder}/secrets/*") ?: []);

                    return new ContainerResult(new Some($code), $output);
                },
            );
        });

        $target = RecordReference::to(Agent::class, $agent->id);

        return $this->domain(AgentCheckRunner::class)->run($owner, $target, $command);
    }

    /**
     * Expects that no container starts.
     */
    private function expectNoContainer(): void
    {
        $containers = $this->createMock(ShortLivedContainerRunner::class);

        $containers->expects($this->never())->method('run');

        $this->app->instance(ShortLivedContainerRunner::class, $containers);
    }

    /**
     * An agent of the user.
     */
    #[WritesRecords('an agent that a user started, whose program would have to run for it')]
    private function ownedAgent(Actor $owner): Agent
    {
        $agent = Agent::query()->where('actor_id', $this->agentActor()->actorId())->firstOrFail();

        $agent->forceFill(['owner_actor_id' => $owner->actorId()])->saveQuietly();

        return $agent;
    }
}
