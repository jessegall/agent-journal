<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\States;

use App\Drivers\Claude\TerminalDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Instructions\InstructionComposer;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Mcp\Tools\ReadOverviewTool;
use Domain\Core\Agents\Overview\JournalOverviewSection;
use Domain\Core\Agents\States\PublishedTextState;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Tests\Support\Attributes\StateTest;
use Tests\Support\EngineTestCase;

#[StateTest(PublishedTextState::class)]
final class PublishedTextStateTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_only_an_agent_on_the_users_machine_reads_the_journals_text_in_its_overview(): void
    {
        $this->actor();

        $section = $this->app->make(JournalOverviewSection::class);
        $onMachine = $this->terminalAgent();
        $journalText = $this->app->make(InstructionComposer::class)->textFor($onMachine);

        $this->assertSame([$journalText], $section->linesFor($onMachine));
        $this->assertSame([], $section->linesFor($this->agentActor()));
    }

    public function test_a_session_starts_with_one_line_and_holds_the_tools_until_the_overview_was_read(): void
    {
        $this->actor();

        $agent = $this->terminalAgent();
        $line = __('agents.prompts.read_overview', ['tool' => ReadOverviewTool::NAME]);
        $refusal = __('agents.prompts.read_overview_first', ['tool' => ReadOverviewTool::NAME]);

        $start = $this->dispatch(
            new ListenHookCommand($agent->actorId(), HookCall::ofHookType(HookType::SessionStarted)),
        );

        $this->assertSame($line, $start->context->get());
        $this->assertSame($refusal, $this->answerTo($agent, 'PreToolUse', 'Bash', ToolType::Shell)->reason->get());

        $overview = 'mcp__journal__'.ReadOverviewTool::NAME;

        $this->assertTrue($this->answerTo($agent, 'PreToolUse', $overview, ToolType::Journal)->reason->isEmpty());

        $this->answerTo($agent, 'PostToolUse', $overview, ToolType::Journal);

        $this->assertTrue($this->answerTo($agent, 'PreToolUse', 'Bash', ToolType::Shell)->reason->isEmpty());
    }

    /**
     * An agent whose driver runs in a terminal on the user's machine.
     */
    private function terminalAgent(): Actor
    {
        return $this->dispatch(
            new CreateAgentCommand(
                $this->accountId(),
                CreateAgentData::new(driver: TerminalDriver::class, model: 'haiku', effort: 'low'),
            ),
        );
    }

    /**
     * The answer to the agent's driver at a hook of the tool.
     */
    private function answerTo(Actor $agent, string $event, string $tool, ToolType $type): HookResponse
    {
        $call = new HookCall(
            $event,
            [],
            $type,
            toolName: new Some($tool),
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        return $this->dispatch(new ListenHookCommand($agent->actorId(), $call));
    }
}
