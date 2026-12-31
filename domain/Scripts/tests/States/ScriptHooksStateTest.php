<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\States;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Tests\Support\ResolvesMessages;
use Domain\Notifications\Tests\Support\ResolvesNotifications;
use Domain\Scripts\Commands\CreateScript\CreateScriptCommand;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\States\ScriptHooksState;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ScriptHooksState::class)]
final class ScriptHooksStateTest extends EngineTestCase
{
    use ResolvesMessages;
    use ResolvesNotifications;
    use SeedsAccounts;

    private const string SENT_LINE = 'Read the diff.';

    /**
     * The words of a script for the hooks that have another name in the code.
     */
    private const array WORDS = ['NativeStarted' => 'SubagentStarted', 'NativeStopped' => 'SubagentStopped'];

    public function test_a_saved_script_returns_an_agent_s_hook(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $source = "GLOBAL SCOPE Journal.Actors.Scope.Agent\n\nON Journal.Agents.Hooks.PromptSubmitted AS hook\n  IF hook.prompt IS \"review\"\n    SEND \"Read the diff.\"\n  END\nEND\n";

        $this->dispatch(
            new CreateScriptCommand(None::create(), CreateScriptData::new(name: 'Review', source: $source)),
        );

        $call = new HookCall(
            'UserPromptSubmit',
            ['prompt' => 'review'],
            ToolType::Other,
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        $response = $this->dispatch(new ListenHookCommand($agent->actorId(), $call));

        $this->assertSame(self::SENT_LINE, $response->context->getOrElse(''));
    }

    public function test_every_hook_of_an_agent_runs_the_handlers_that_wait_for_it(): void
    {
        $this->actor();

        $agent = $this->agentActor();

        $driverHooks = array_filter(
            HookType::cases(),
            static fn (HookType $hookType): bool => $hookType->isNot(HookType::WakeRequested)
                && $hookType->isNot(HookType::InterruptRequested)
                && $hookType->isNot(HookType::CompactionStarted)
                && $hookType->isNot(HookType::CompactionFinished),
        );

        foreach ($driverHooks as $hookType) {
            $word = self::WORDS[$hookType->name] ?? $hookType->name;
            $source = "USE Journal.Agents.Hooks\n\nGLOBAL SCOPE Journal.Actors.Scope.Agent\n\nON {$word} AS hook\n  SEND \"{$hookType->name}\"\nEND\n";

            $this->dispatch(
                new CreateScriptCommand(None::create(), CreateScriptData::new(name: $hookType->name, source: $source)),
            );
        }

        $given = '';

        foreach ($driverHooks as $hookType) {
            $callCall = new HookCall(
                $hookType->value,
                [],
                ToolType::Other,
                toolName: new Some('Bash'),
                shellCall: None::create(),
                toolSummary: None::create(),
            );

            $response = $this->dispatch(new ListenHookCommand($agent->actorId(), $callCall));
            $given .= $response->context->getOrElse('').$response->reason->getOrElse('');
        }

        $nextCall = new HookCall(
            HookType::ToolRequested->value,
            [],
            ToolType::Other,
            toolName: new Some('Bash'),
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        $given .= $this->dispatch(new ListenHookCommand($agent->actorId(), $nextCall))->context->getOrElse('');

        foreach ($driverHooks as $hookType) {
            $this->assertStringContainsString($hookType->name, $given, $hookType->name);
        }
    }
}
