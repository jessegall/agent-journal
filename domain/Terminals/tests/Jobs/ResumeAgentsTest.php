<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Jobs;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\Sessions\Commands\ReceiveHookCall\ReceiveHookCallCommand;
use App\Engine\Sessions\CurrentRun;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\Events\AgentGoesOnAfterStop;
use Domain\Terminals\Commands\AllowTerminalChatContinuation\AllowTerminalChatContinuationCommand;
use Domain\Terminals\Commands\ReconnectTerminalChat\ReconnectTerminalChatCommand;
use Domain\Terminals\Commands\RequestTerminalChatContinuation\RequestTerminalChatContinuationCommand;
use Domain\Terminals\Data\AllowTerminalChatContinuationData;
use Domain\Terminals\Data\ContinuationProofData;
use Domain\Terminals\Data\RequestTerminalChatContinuationData;
use Domain\Terminals\Data\TerminalAgentStartData;
use Domain\Terminals\Jobs\ResumeAgents;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\DispatchesLocalAgents;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ResumeAgents::class)]
final class ResumeAgentsTest extends EngineTestCase
{
    use DispatchesLocalAgents;

    public function test_a_child_cut_off_before_the_terminal_closed_goes_on_once_however_long_it_took(): void
    {
        $parent = $this->startedParent();
        $start = $this->startedChildOf($parent);
        $firstRunId = DriverRun::query()->withToken($start->token)->sole()->id;

        $this->travel(1)->seconds();
        $this->receive($start, 'UserPromptSubmit', ['prompt' => 'Judge the plan.']);
        $this->endProgramOf($start);
        $this->closeTerminalOf($parent);
        $this->travel(2)->hours();
        $this->reopenTerminalOf($parent);
        $this->resumeChildrenOf($parent);
        $this->resumeChildrenOf($parent);

        $starts = $this->startsOf($parent);

        $this->assertCount(1, $starts);
        $this->assertSame(strtolower($firstRunId), $starts[0]->previousRun);
    }

    public function test_a_child_whose_program_still_runs_when_the_terminal_closes_is_not_stopped_with_it(): void
    {
        $parent = $this->startedParent();
        $start = $this->startedChildOf($parent);

        $this->travel(1)->seconds();
        $this->receive($start, 'UserPromptSubmit', ['prompt' => 'Judge the plan.']);
        $this->closeTerminalOf($parent);
        $this->reopenTerminalOf($parent);
        $this->recordEvents();
        $this->resumeChildrenOf($parent);

        $this->assertNotRaised(AgentGoesOnAfterStop::class);
        $this->assertFalse(DriverRun::query()->withToken($start->token)->sole()->is_ended);
    }

    public function test_a_child_cut_off_after_the_terminal_closed_goes_on_with_it(): void
    {
        $parent = $this->startedParent();
        $start = $this->startedChildOf($parent);

        $this->travel(1)->seconds();
        $this->receive($start, 'UserPromptSubmit', ['prompt' => 'Judge the plan.']);
        $this->closeTerminalOf($parent);
        $this->endProgramOf($start);
        $this->reopenTerminalOf($parent);
        $this->resumeChildrenOf($parent);

        $this->assertCount(1, $this->startsOf($parent));
    }

    public function test_a_child_between_two_turns_stays_as_it_is(): void
    {
        $parent = $this->startedParent();
        $start = $this->startedChildOf($parent);

        $this->closeTerminalOf($parent);
        $this->endProgramOf($start);
        $this->reopenTerminalOf($parent);
        $this->resumeChildrenOf($parent);

        $this->assertSame([], $this->startsOf($parent));
    }

    /**
     * Ends the program in the terminal of the parent, as closing it does.
     */
    private function closeTerminalOf(TerminalChat $parent): void
    {
        $this->withToken('a-terminal-token')->post('/terminal/sessions/end')->assertNoContent();
    }

    /**
     * Has a new terminal of the owner go on with the chat of the parent.
     */
    private function reopenTerminalOf(TerminalChat $parent): void
    {
        $data = RequestTerminalChatContinuationData::new('ABC123', hash('sha256', 'a-secret'), 'laptop');
        $this->dispatch(new RequestTerminalChatContinuationCommand($parent->id, $data));

        $code = AllowTerminalChatContinuationData::new($parent->fresh()->continue_code->get());
        $this->dispatch(new AllowTerminalChatContinuationCommand($parent->id, $code));

        $proof = ContinuationProofData::new(hash('sha256', 'a-secret'), $parent->fresh()->version);

        $this->dispatch(new ReconnectTerminalChatCommand(
            $parent->id,
            $parent->project_id,
            DriverRun::hashOf('a-new-token'),
            $proof,
        ));
    }

    /**
     * The start of a new child agent of the agent, which its terminal took.
     */
    private function startedChildOf(TerminalChat $parent): TerminalAgentStartData
    {
        $this->dispatchedBy($parent);

        return $this->startsOf($parent)[0];
    }

    /**
     * Sends the hook call of the child agent's driver to the journal.
     *
     * @param  TerminalAgentStartData  $start
     * @param  string  $event
     * @param  array<string, mixed>  $payload
     */
    private function receive(TerminalAgentStartData $start, string $event, array $payload): void
    {
        $run = DriverRun::query()->withToken($start->token)->sole();
        $call = new HookCall($event, $payload, ToolType::Other, shellCall: None::create(), toolSummary: None::create());

        $this->asActor($run->actor_id, function () use ($run, $call): void {
            $this->app->make(CurrentRun::class)->enter($run->asResource());

            $this->dispatch(new ReceiveHookCallCommand($run->id, $call));
        });
    }

    /**
     * Ends the program of the child agent without a failure, as when its machine shuts down.
     */
    private function endProgramOf(TerminalAgentStartData $start): void
    {
        $this->withToken($start->token)->post('/terminal/sessions/end')->assertNoContent();
    }

    /**
     * Runs the job for the child agents of the agent.
     */
    private function resumeChildrenOf(TerminalChat $parent): void
    {
        $this->app->call([new ResumeAgents($parent->agent_actor_id), 'handle']);
    }
}
