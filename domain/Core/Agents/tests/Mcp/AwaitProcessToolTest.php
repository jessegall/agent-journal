<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Mcp;

use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\Models\Process;
use App\Mcp\JournalServer;
use Domain\Core\Agents\Events\AgentWaitStarted;
use Domain\Core\Agents\Jobs\DeliverNotice;
use Domain\Core\Agents\Mcp\Tools\AwaitProcessTool;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Agents\Tests\Support\StartsBackgroundProcesses;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

#[ToolTest(AwaitProcessTool::class)]
final class AwaitProcessToolTest extends EngineTestCase
{
    use SeedsAccounts;
    use StartsBackgroundProcesses;

    /**
     * The inbox id.
     */
    private const string INBOX_ID = '01JBBBBBBBBBBBBBBBBBBBBBBB';

    public function test_the_acting_agent_waits_for_its_running_process(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $processId = $this->backgroundProcessOf($agent, self::INBOX_ID, 'tests', 'npm test');
        $number = Process::query()->findOrFail($processId)->number->get();

        $this->recordEvents();

        $this->asActor($agent, fn () => JournalServer::tool(AwaitProcessTool::class, ['process' => $number])
            ->assertHasNoErrors()
            ->assertSee(__('agents.mcp.tools.await_process.answer')));

        $this->assertRaised(AgentWaitStarted::class, fn (
            AgentWaitStarted $started,
        ): bool => $started->actorId === $agent->actorId()
            && $started->processId === $processId
            && $started->inboxId->get() === self::INBOX_ID);
    }

    public function test_a_process_that_ended_already_is_not_waited_for(): void
    {
        Queue::fake([DeliverNotice::class]);

        $this->actor();

        $agent = $this->agentActor();
        $processId = $this->backgroundProcessOf($agent, self::INBOX_ID, 'tests', 'npm test');
        $this->dispatch(new FinishProcessCommand($processId, FinishProcessData::new(0, 'passed')));

        $this->recordEvents();

        $this->asActor($agent, fn () => JournalServer::tool(AwaitProcessTool::class, ['process' => $processId])
            ->assertHasNoErrors()
            ->assertSee(__('agents.mcp.tools.await_process.ended')));

        $this->assertNotRaised(AgentWaitStarted::class);
    }

    public function test_a_command_line_in_place_of_a_process_is_refused(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $processId = $this->backgroundProcessOf($agent, self::INBOX_ID, 'tests', 'npm test');

        $this->recordEvents();

        $this->asActor($agent, fn () => JournalServer::tool(AwaitProcessTool::class, [
            'process' => $processId,
            'command' => 'npm test',
        ])->assertHasErrors());

        $this->assertNotRaised(AgentWaitStarted::class);
    }

    public function test_a_process_the_agent_did_not_start_is_refused(): void
    {
        $this->actor();

        $agent = $this->agentActor();

        $this->asActor($agent, fn () => JournalServer::tool(AwaitProcessTool::class, [
            'process' => '01JPROCESSAAAAAAAAAAAAAAAA',
        ])->assertHasErrors());
    }
}
