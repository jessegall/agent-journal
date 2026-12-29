<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Support;

use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\States\Enums\HookType;
use Domain\Chat\Data\ChatAgentTurnData;
use Domain\Chat\Support\ChatAgentTurnReader;
use Domain\Core\Agents\Tests\Support\SeedsStarts;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ChatAgentTurnReader::class)]
final class ChatAgentTurnReaderTest extends EngineTestCase
{
    use SeedsInbox;
    use SeedsStarts;
    use SeedsToolCalls;

    private string $chatId;

    private string $runId;

    public function test_an_agent_rests_until_a_turn_runs_and_again_once_it_ended(): void
    {
        $chatId = $this->openInbox('Talk', [$this->actor()])->id;

        $this->assertEquals(ChatAgentTurnData::none(), $this->turnIn($chatId));

        $this->openTurn();

        $this->assertTrue($this->turn()->isWorking);
        $this->assertTrue($this->turn()->stop->isDefined());

        $this->dispatch(new EndDriverRunCommand($this->runId));

        $this->assertTrue($this->turn()->stop->isEmpty());
    }

    public function test_the_turn_tells_how_far_the_runs_of_the_chat_are_and_that_only_goes_up(): void
    {
        $this->openTurn();
        $started = $this->turn()->moment->get();
        $this->record(HookType::PromptSubmitted);
        $working = $this->turn()->moment->get();

        $this->dispatch(new EndDriverRunCommand($this->runId));
        $ended = $this->turn()->moment->get();

        $this->assertSame([$this->runId, 0, false], [$started->runId, $started->call, $started->isOver]);
        $this->assertGreaterThan($started->call, $working->call);
        $this->assertSame([$this->runId, $working->call, true], [$ended->runId, $ended->call, $ended->isOver]);
    }

    public function test_an_agent_whose_driver_tells_nothing_yet_works_and_does_not_think(): void
    {
        $this->openTurn();

        $this->assertTrue($this->turn()->isWorking);
        $this->assertFalse($this->turn()->isThinking);
    }

    public function test_an_agent_thinks_between_two_tools_and_never_during_a_long_one(): void
    {
        $this->openTurn();
        $this->record(HookType::PromptSubmitted);

        $this->assertTrue($this->turn()->isThinking);

        $this->record(HookType::ToolRequested, 'one');
        $this->travel(1)->hours();

        $this->assertTrue($this->turn()->isWorking);
        $this->assertFalse($this->turn()->isThinking);

        $this->record(HookType::ToolFinished, 'one');

        $this->assertTrue($this->turn()->isThinking);
    }

    public function test_an_agent_does_not_think_while_one_of_several_tools_still_runs(): void
    {
        $this->openTurn();
        $this->record(HookType::PromptSubmitted);
        $this->record(HookType::ToolRequested, 'long');
        $this->record(HookType::ToolRequested, 'short');
        $this->record(HookType::ToolFinished, 'short');

        $this->assertFalse($this->turn()->isThinking);

        $this->record(HookType::ToolFinished, 'long');

        $this->assertTrue($this->turn()->isThinking);
    }

    public function test_a_refused_tool_does_not_count_as_one_that_runs(): void
    {
        $this->openTurn();
        $this->record(HookType::PromptSubmitted);
        $this->useTool($this->runId, 'Bash', ToolType::Shell, decision: HookDecision::Deny);

        $this->assertTrue($this->turn()->isThinking);
    }

    public function test_an_agent_that_still_starts_does_not_work_and_can_be_stopped(): void
    {
        $agent = $this->agentStartingAt(StartStep::MakeContainer, $this->actor());
        $chatId = $this->startOf($agent)->inbox_id;

        $this->startChatRun($agent, $chatId);

        $this->assertFalse($this->turnIn($chatId)->isWorking);
        $this->assertFalse($this->turnIn($chatId)->isThinking);
        $this->assertTrue($this->turnIn($chatId)->stop->isDefined());
    }

    /**
     * Opens a chat with an agent that works in it.
     */
    private function openTurn(): void
    {
        $agent = $this->newActor();

        $this->chatId = $this->openInbox('Work', [$this->actor(), $agent])->id;
        $this->runId = $this->startChatRun($agent, $this->chatId);
    }

    /**
     * Records that the driver of the run made the call, of a tool when it has a key.
     */
    private function record(HookType $type, string $toolKey = ''): void
    {
        $call = new HookCall($type->value, ['tool_use_id' => $toolKey], ToolType::Shell);

        $this->dispatch(new RecordHookCallCommand($this->runId, $call, HookResponse::neutral()));
    }

    /**
     * The turn of the chat with the working agent.
     */
    private function turn(): ChatAgentTurnData
    {
        return $this->turnIn($this->chatId);
    }

    /**
     * The turn that runs for the chat.
     */
    private function turnIn(string $chatId): ChatAgentTurnData
    {
        return $this->app->make(ChatAgentTurnReader::class)->turnIn($chatId);
    }
}
