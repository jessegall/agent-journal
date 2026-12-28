<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Jobs;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\Sessions\Commands\ReceiveHookCall\ReceiveHookCallCommand;
use App\Engine\Sessions\CurrentRun;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Terminals\Data\TerminalAgentStartData;
use Domain\Terminals\Jobs\ResumeAgents;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\DispatchesLocalAgents;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(ResumeAgents::class)]
final class ResumeAgentsTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use DispatchesLocalAgents;

    public function test_a_child_whose_turn_was_cut_off_goes_on_once(): void
    {
        $parent = $this->startedParent();
        $start = $this->startedChildOf($parent);
        $firstRunId = DriverRun::query()->withToken($start->token)->sole()->id;

        $this->receive($start, 'UserPromptSubmit', ['prompt' => 'Judge the plan.']);
        $this->endProgramOf($start);

        $queries = $this->queriesOn('agent_assignments', fn () => $this->resumeChildrenOf($parent));
        $this->resumeChildrenOf($parent);

        $starts = $this->startsOf($parent);

        $this->assertCount(1, $starts);
        $this->assertStringContainsString('"child_actor_id" in (?)', $queries[0]);
        $this->assertSame(strtolower($firstRunId), $starts[0]->previousRun);
    }

    public function test_a_child_between_two_turns_stays_as_it_is(): void
    {
        $parent = $this->startedParent();
        $start = $this->startedChildOf($parent);

        $this->endProgramOf($start);
        $this->resumeChildrenOf($parent);

        $this->assertSame([], $this->startsOf($parent));
    }

    public function test_assignment_reads_stay_constant_when_several_children_resume(): void
    {
        $parent = $this->startedParent();
        $resume = fn () => $this->resumeChildrenOf($parent);

        $this->cutOffChildOf($parent);
        $this->cutOffChildOf($parent);

        $many = $this->queriesOn('agent_assignments', $resume);

        $this->assertStringContainsString('"child_actor_id" in (?, ?)', $many[0]);
        $this->assertCount(2, $this->startsOf($parent));
    }

    public function test_a_turn_that_was_cut_off_long_ago_does_not_go_on(): void
    {
        $parent = $this->startedParent();
        $start = $this->startedChildOf($parent);

        $this->receive($start, 'UserPromptSubmit', ['prompt' => 'Judge the plan.']);
        $this->endProgramOf($start);
        $this->travel(2)->hours();
        $this->resumeChildrenOf($parent);

        $this->assertSame([], $this->startsOf($parent));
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
     * Creates a child agent and ends its program in the middle of a turn.
     */
    private function cutOffChildOf(TerminalChat $parent): void
    {
        $start = $this->startedChildOf($parent);
        $this->receive($start, 'UserPromptSubmit', ['prompt' => 'Judge the plan.']);
        $this->endProgramOf($start);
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
     * Ends the program of the child agent without a failure, as when the terminal of its parent closes.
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
