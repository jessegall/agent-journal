<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\States;

use App\Drivers\Claude\TerminalDriver;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Instructions\InstructionComposer;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Enums\HookType;
use App\Engine\Testing\Attributes\StateTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Actors\Contracts\ActorsApi;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\States\PublishedTextState;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;

#[StateTest(PublishedTextState::class)]
final class PublishedTextStateTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_an_agent_the_journal_runs_itself_is_given_no_published_text(): void
    {
        $agent = $this->agentActor();
        $journalText = $this->app->make(InstructionComposer::class)->textFor($agent);

        $start = $this->dispatch(
            new ListenHookCommand($agent->actorId(), HookCall::ofHookType(HookType::SessionStarted)),
        );

        $call = new HookCall(
            'PreToolUse',
            [],
            ToolType::Shell,
            toolName: new Some('Bash'),
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        $next = $this->dispatch(new ListenHookCommand($agent->actorId(), $call));

        $this->assertStringNotContainsString($journalText, $start->context->getOrElse(''));
        $this->assertStringNotContainsString($journalText, $next->context->getOrElse(''));
    }

    public function test_an_agent_on_the_users_machine_is_given_the_journals_text_when_its_session_starts(): void
    {
        $this->actor();

        $actors = $this->domain(ActorsApi::class);
        $agent = $actors->findOrFail($actors->create()->id);

        $this->dispatch(
            new CreateAgentCommand(
                $agent->actorId(),
                $this->accountId(),
                CreateAgentData::new(driver: TerminalDriver::class, model: 'haiku', effort: 'low'),
            ),
        );

        $journalText = $this->app->make(InstructionComposer::class)->textFor($agent);

        $start = $this->dispatch(
            new ListenHookCommand($agent->actorId(), HookCall::ofHookType(HookType::SessionStarted)),
        );

        $this->assertStringContainsString($journalText, $start->context->getOrElse(''));
    }
}
