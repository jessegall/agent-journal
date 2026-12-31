<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\States;

use App\Drivers\Codex\AppServerDriver;
use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\Exceptions\CommandRefusedByState;
use App\Engine\Drivers\Dto\AgentChoice;
use App\Engine\Options\Some;
use Domain\Core\Agents\Commands\AssignAgent\AssignAgentCommand;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Data\AssignmentReceiptData;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Dto\OnMachine;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Integrations\Commands\LimitAgent\LimitAgentCommand;
use Domain\Integrations\Events\OutcomeUnwritten;
use Domain\Integrations\States\IntegrationsRootState;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(IntegrationsRootState::class)]
final class IntegrationsRootStateTest extends EngineTestCase
{
    use SeedsAssignments;

    public function test_an_agent_with_a_list_and_one_below_it_start_no_agent_but_by_dispatch(): void
    {
        $accountId = $this->codexAccount('Agents');
        $lead = $this->agentOn($accountId);
        $child = $this->agentOn($accountId);
        $inboxId = $this->openInbox('Below', [$lead, $child])->id;
        $receipt = AssignmentReceiptData::new('inbox:'.$inboxId, hash('sha256', 'request'), hash('sha256', 'work'));
        $this->dispatch(new AssignAgentCommand($lead->id, $child->id, $inboxId, 'Look it up.', $receipt));
        $this->dispatch(new LimitAgentCommand($lead->id, new Some([])));

        foreach ([$lead, $child] as $starter) {
            $this->assertRefusedToStart($starter, $accountId);
        }

        $this->dispatch(new LimitAgentCommand($lead->id));

        $this->assertNotSame('', $this->createAs($lead, $accountId)->id);
    }

    /**
     * Asserts the agent can neither create an agent nor start one on a machine.
     */
    private function assertRefusedToStart(AgentResource $agent, string $accountId): void
    {
        $choice = new AgentChoice(new CodexAccountProvider(), 'gpt-6-luna', 'low');
        $onMachine = fn () => $this->app->make(AgentsApi::class)->start(
            new OnMachine(OnMachine::ANY),
            $choice,
            'Helper',
        );
        $refusal = __('integrations.prompts.start_refused.listed');
        $isRefusal = static fn (CommandRefusedByState $no): bool => $no->getMessage() === $refusal;

        $this->assertThrows(fn () => $this->createAs($agent, $accountId), $isRefusal);
        $this->assertThrows(fn () => $this->asActor($this->actorOf($agent), $onMachine), $isRefusal);
    }

    /**
     * The agent that the agent creates.
     */
    private function createAs(AgentResource $agent, string $accountId): AgentResource
    {
        $data = CreateAgentData::new(driver: AppServerDriver::class, model: 'gpt-6-luna', effort: 'low');
        $command = new CreateAgentCommand($accountId, $data);

        return $this->asActor($this->actorOf($agent), fn (): AgentResource => $this->dispatch($command));
    }

    /**
     * The actor the agent is.
     */
    private function actorOf(AgentResource $agent): Actor
    {
        return $this->app->make(ActorResolver::class)->actorOf($agent->actorId);
    }

    public function test_the_agent_that_prepared_a_change_alone_hears_what_came_of_it(): void
    {
        $agent = $this->agentActor();
        $other = $this->agentActor();

        event(new OutcomeUnwritten($agent->actorId(), 'notice:1', 'It was sent.', $this->actor()->actorId()));

        $this->assertStringContainsString('It was sent.', $this->toolRequestOf($agent)->context->getOrElse(''));
        $this->assertStringNotContainsString('It was sent.', $this->toolRequestOf($other)->context->getOrElse(''));
    }
}
