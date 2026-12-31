<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Mcp\JournalServer;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Plugins\Commands\PluginProposalCommand;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Mcp\Tools\CreatePluginProposalTool;
use Domain\Plugins\Models\PluginProposal;
use Domain\Projects\Contracts\WorkingProjectReader;
use Domain\Projects\Models\Project;
use Illuminate\Support\Facades\Queue;
use Laravel\Mcp\Server\Testing\TestResponse;

/**
 * An agent of the owner that proposes plugins in the project it works in.
 */
trait ProposesPlugins
{
    use SeedsAccounts;
    use SeedsAssignments;

    /**
     * The address a plugin in Git comes from.
     */
    protected const string REPOSITORY = 'https://git.example/plugins/line-counter.git';

    protected Actor $agent;

    protected string $chatId;

    /**
     * Lets an agent work in the first checkout of the project, in a chat with the owner.
     */
    protected function agentIn(Project $project): void
    {
        Queue::fake([StartWithNotice::class]);

        $this->agent = $this->agentActor();
        $this->chatId = $this->openInbox('Webshop', [$this->owner, $this->agent])->id;

        $checkoutId = $project->workingCheckouts()->firstOrFail()->id;
        $agentId = $this->agent->actorId();
        $working = $this->createStub(WorkingProjectReader::class);

        $working->method('projectOf')->willReturnCallback(
            static fn (string $actorId): Option => Option::when($actorId === $agentId, $project->id),
        );

        $working->method('checkoutOf')->willReturnCallback(
            static fn (string $actorId): Option => Option::when($actorId === $agentId, $checkoutId),
        );

        $this->app->instance(WorkingProjectReader::class, $working);
    }

    /**
     * What the agent gets when it proposes the plugin.
     *
     * @param  array<string, string>  $fields
     * @return TestResponse
     */
    protected function propose(array $fields): TestResponse
    {
        return $this->asActor($this->agent, function () use ($fields): TestResponse {
            $this->workInRun($this->agent, $this->chatId);

            return JournalServer::tool(CreatePluginProposalTool::class, [
                'reason' => 'It checks the code.',
                ...$fields,
            ]);
        });
    }

    /**
     * The proposal of the version, whose package stands in the imports folder.
     *
     * @param  string  $version
     * @param  list<string>  $permissions
     * @return PluginProposal
     */
    protected function proposedImport(string $version, array $permissions = ['project.read']): PluginProposal
    {
        $this->importFolder($version, $permissions);

        $this->propose([
            'source' => 'folder',
            'location' => $version,
        ])->assertHasNoErrors();

        return PluginProposal::query()->latest('id')->firstOrFail();
    }

    /**
     * The proposal of a plugin at the address in Git, of its first version.
     */
    protected function proposedRepository(): PluginProposal
    {
        $this->propose([
            'source' => 'git',
            'location' => self::REPOSITORY,
            'revision' => 'v1.0.0',
        ])
            ->assertHasNoErrors();

        return PluginProposal::query()->latest('id')->firstOrFail();
    }

    /**
     * Lets the container that fetches from Git print this so many times, and never more.
     */
    protected function gitPrints(string $output, int $times): void
    {
        $containers = $this->createMock(ShortLivedContainerRunner::class);

        $containers->expects($this->exactly($times))
            ->method('run')
            ->willReturn(new ContainerResult(new Some(0), $output));

        $this->app->instance(ShortLivedContainerRunner::class, $containers);
    }

    /**
     * What the agent reads at its next tool.
     */
    protected function lineForAgent(): string
    {
        return $this->toolRequestOf($this->agent)->context->getOrElse('');
    }

    /**
     * Expects that the actor cannot do it, and that the proposal still waits.
     *
     * @param  Actor  $actor
     * @param  PluginProposalCommand  $command
     * @param  PluginProposal  $proposal
     */
    protected function assertNotDecidedBy(Actor $actor, PluginProposalCommand $command, PluginProposal $proposal): void
    {
        $this->assertThrows(fn () => $this->asActor($actor, fn () => $this->dispatch($command)), PluginRefused::class);

        $this->assertTrue($proposal->refresh()->isWaiting());
    }
}
