<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\Some;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use Domain\Core\Agents\Events\AgentNoticeHeld;
use Domain\Toolkits\Commands\ApproveImageProposal\ApproveImageProposalCommand;
use Domain\Toolkits\Commands\ImportToolkitCatalogue\ImportToolkitCatalogueCommand;
use Domain\Toolkits\Events\ToolkitImageBuildEnded;
use Domain\Toolkits\States\ToolkitsRootState;
use Domain\Toolkits\Tests\Support\ProposesImageTools;
use Domain\Toolkits\Tests\Support\RequestsToolkitBuilds;
use Domain\Toolkits\Tests\Support\WorksToolkitAttempts;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\Journal\AssertableJournal;

#[TestSubject(ToolkitsRootState::class)]
final class ToolkitsRootStateTest extends EngineTestCase
{
    use ProposesImageTools;
    use RequestsToolkitBuilds;
    use WorksToolkitAttempts;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();
    }

    public function test_the_agent_that_proposed_hears_the_answer(): void
    {
        $image = $this->createImage('Web tools');
        $agent = $this->agentActor();
        $proposal = $this->propose($agent, $image);

        $this->dispatch(new ApproveImageProposalCommand($proposal->id));

        $call = new HookCall('PreToolUse', [], ToolType::Shell, toolName: new Some('Bash'));
        $listen = new ListenHookCommand($agent->actorId(), $call);
        $answer = $this->asActor($agent, fn () => $this->dispatch($listen));

        $this->assertStringContainsString('rsync', $answer->context->getOrElse(''));
    }

    public function test_both_requesters_hear_once_after_both_provider_builds_end(): void
    {
        $this->prepareBuilds();
        $image = $this->createImage('Search', ['search']);
        $first = $this->agentActor();
        $second = $this->agentActor();
        $other = $this->agentActor();

        $this->asActor($first, fn () => $this->buildImage($image));
        $this->asActor($second, fn () => $this->buildImage($image));
        $builds = $this->buildsOfImage($image)->values();
        $this->assertCount(2, $builds);

        $this->passBuild($builds[0]);

        $this->assertStringNotContainsString($image->id, $this->nextContext($first));
        $this->assertStringNotContainsString($image->id, $this->nextContext($second));

        $last = $builds[1];
        $requesters = [$first->actorId(), $second->actorId()];

        $this->journal->dispatched([
            fn () => $this->passBuild($last),
        ], static function (AssertableJournal $journal) use ($requesters): void {
            $journal->assertRaised(ToolkitImageBuildEnded::class, times: 1);
            $journal->assertRaised(
                ToolkitImageBuildEnded::class,
                static fn (ToolkitImageBuildEnded $event): bool => $event->actorIds === $requesters,
            );
            $journal->assertRaised(
                AgentNoticeHeld::class,
                static fn (AgentNoticeHeld $event): bool => $event->startsAgent
                    && in_array($event->actorId, $requesters, true),
                times: 2,
            );
        });

        foreach ([$first, $second] as $agent) {
            $this->assertStringContainsString($image->id, $this->nextContext($agent));
            $this->assertStringNotContainsString($image->id, $this->nextContext($agent));
        }

        $this->assertStringNotContainsString($image->id, $this->nextContext($other));
        $this->assertSame([], $builds[1]->refresh()->waiting_actor_ids);
    }

    public function test_a_failure_is_reported_even_when_the_other_provider_finishes_last(): void
    {
        $this->prepareBuilds();
        $image = $this->createImage('Search', ['search']);
        $agent = $this->agentActor();

        $this->asActor($agent, fn () => $this->buildImage($image));
        $builds = $this->buildsOfImage($image)->keyBy('target.provider');
        $failed = $builds['claude'];

        $this->claim($failed, 'secret-1');
        $this->finish($failed, 1, 'secret-1', hasFailedInstall: true);

        $this->assertStringNotContainsString('toolkit_images_index', $this->nextContext($agent));

        $this->passBuild($builds['codex']);

        $line = $this->nextContext($agent);

        $this->assertStringContainsString('claude', $line);
        $this->assertStringContainsString('toolkit_images_index', $line);
    }

    public function test_an_image_built_by_a_user_has_no_recipients(): void
    {
        $this->prepareBuilds();
        $image = $this->createImage('Search', ['search']);
        $this->buildImage($image);
        $this->recordEvents();

        foreach ($this->buildsOfImage($image) as $build) {
            $this->passBuild($build);
        }

        $this->assertNotRaised(ToolkitImageBuildEnded::class);
    }

    /**
     * Makes both providers' build targets available to the tests.
     */
    private function prepareBuilds(): void
    {
        $this->useDockerStandIn();
        $this->holdBuilds();
        $this->dispatch(new ImportToolkitCatalogueCommand());
        $this->observeTarget('claude');
        $this->observeTarget('codex');
    }

    /**
     * The context the journal gives an agent with its next step.
     */
    private function nextContext(Actor $agent): string
    {
        $call = new HookCall('PreToolUse', [], ToolType::Shell, toolName: new Some('Bash'));
        $listen = new ListenHookCommand($agent->actorId(), $call);
        $answer = $this->asActor($agent, fn () => $this->dispatch($listen));

        return $answer->context->getOrElse('');
    }
}
