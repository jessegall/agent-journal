<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\States;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Instructions\InstructionComposer;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Enums\HookType;
use App\Engine\Testing\Attributes\StateTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Agents\States\PublishedTextState;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use PhpOption\None;

#[StateTest(PublishedTextState::class)]
final class PublishedTextStateTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_an_agent_the_journal_runs_itself_is_given_no_published_text(): void
    {
        $agent = $this->agentActor();
        $journalText = $this->app->make(InstructionComposer::class)->textFor($agent);

        $start = $this->dispatch(new ListenHookCommand($agent->getKey(), HookCall::ofHookType(HookType::SessionStarted)));
        $tool = new HookCall('PreToolUse', 'Bash', None::create(), [], ToolType::Shell, None::create());
        $next = $this->dispatch(new ListenHookCommand($agent->getKey(), $tool));

        $this->assertStringNotContainsString($journalText, $start->context);
        $this->assertStringNotContainsString($journalText, $next->context);
    }
}
