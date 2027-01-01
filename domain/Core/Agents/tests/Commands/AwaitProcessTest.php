<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use App\Engine\Options\Some;
use App\Engine\Shell\Events\ProcessEndShown;
use Domain\Core\Agents\Commands\AwaitProcess\AwaitProcessCommand;
use Domain\Core\Agents\Enums\AwaitOutcome;
use Domain\Core\Agents\Events\AgentWaitStarted;
use Domain\Core\Agents\Exceptions\AgentRefused;
use Domain\Core\Agents\Jobs\DeliverNotice;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Domain\Core\Agents\Tests\Support\StartsBackgroundProcesses;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AwaitProcessCommand::class)]
final class AwaitProcessTest extends EngineTestCase
{
    use RecordsNativeChildren;
    use StartsBackgroundProcesses;

    private const string INBOX_ID = '01JBBBBBBBBBBBBBBBBBBBBBBB';

    public function test_an_agent_waits_for_a_running_process_it_started(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $processId = $this->backgroundProcessOf($agent, self::INBOX_ID, 'the test suite', 'npm test');

        $this->recordEvents();

        $this->asActor(
            $agent,
            fn () => $this->dispatch(new AwaitProcessCommand($processId, Some::create(self::INBOX_ID))),
        );

        $this->assertRaised(AgentWaitStarted::class, fn (
            AgentWaitStarted $started,
        ): bool => $started->actorId === $agent->actorId()
            && $started->processId === $processId
            && $started->title === 'the test suite'
            && $started->inboxId->get() === self::INBOX_ID);
    }

    public function test_a_process_that_ended_is_not_waited_for_and_its_end_counts_as_shown(): void
    {
        Queue::fake([DeliverNotice::class]);

        $this->actor();

        $agent = $this->agentActor();
        $processId = $this->backgroundProcessOf($agent, self::INBOX_ID, 'the test suite', 'npm test');

        $this->finishProcess($processId, 0);

        $this->recordEvents();

        $outcome = $this->asActor($agent, fn (): AwaitOutcome => $this->dispatch(new AwaitProcessCommand($processId)));

        $this->assertSame(AwaitOutcome::Ended, $outcome);
        $this->assertRaised(ProcessEndShown::class);
        $this->assertNotRaised(AgentWaitStarted::class);
    }

    public function test_a_process_nobody_started_is_refused(): void
    {
        $this->actor();

        $agent = $this->agentActor();

        $this->expectExceptionObject(AgentRefused::processNotRunning('01JPROCESSAAAAAAAAAAAAAAAA'));

        $this->asActor($agent, fn () => $this->dispatch(new AwaitProcessCommand('01JPROCESSAAAAAAAAAAAAAAAA')));
    }

    public function test_another_agents_process_is_refused(): void
    {
        $this->actor();

        $processId = $this->backgroundProcessOf($this->agentActor(), self::INBOX_ID, 'the test suite', 'npm test');
        $other = $this->agentOn($this->codexAccount('Other waits'));

        $this->expectExceptionObject(AgentRefused::processNotRunning($processId));

        $this->asActor($other->actorId, fn () => $this->dispatch(new AwaitProcessCommand($processId)));
    }

    public function test_a_child_that_runs_in_the_driver_of_another_may_not_end_its_turn_to_wait(): void
    {
        $this->actor();
        $host = $this->host();
        $child = $this->startedChildOf($host, $this->runOf($host->actorId, 'claude'));
        $processId = $this->backgroundProcessOf($child, self::INBOX_ID, 'the test suite', 'npm test');

        $this->expectExceptionObject(AgentRefused::waitOfNativeAgent());

        $this->asActor($child, fn () => $this->dispatch(new AwaitProcessCommand($processId)));
    }
}
