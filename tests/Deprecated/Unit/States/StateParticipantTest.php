<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\States;

use App\Agents\Inputs\AgentNarrated;
use App\Agents\Inputs\StopFailed;
use App\Deprecated\States\Behaviors\Behaviour;
use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\States\Decisions\StateReplyDecision;
use App\Deprecated\States\Declarations\StateMethodRegistry;
use App\Deprecated\States\RootState;
use App\Deprecated\States\StartPayloads\SessionStart;
use App\Deprecated\States\StateBuilder;
use App\Deprecated\Support\Inputs\Data\HookIdentity;
use PHPUnit\Framework\TestCase;

final class StateParticipantTest extends TestCase
{
    public function test_a_plain_behaviour_uses_the_shared_hook_defaults(): void
    {
        $behaviour = new class extends Behaviour {};
        $hook = new HookIdentity('agent', 'session', 'hook', 'digest');

        self::assertEquals(StateReplyDecision::delegate(), $behaviour->onAgentNarrated(new AgentNarrated($hook, 'A line')));
        self::assertEquals(StateReplyDecision::delegate(), $behaviour->onStopFailed(new StopFailed($hook, 'A failure')));
    }

    public function test_only_overridden_hooks_are_selected_for_the_root(): void
    {
        $methods = new StateMethodRegistry()->forState(RootState::class);

        self::assertArrayHasKey('onAgentNarrated', $methods);
        self::assertArrayNotHasKey('onStopFailed', $methods);
    }

    public function test_a_behaviour_cannot_start_a_frame(): void
    {
        $started = new SessionStart(new StackTarget('agent', 'session'));
        $behaviour = new class($started) extends Behaviour
        {
            public function __construct(SessionStart $started) {}
        };

        self::assertFalse(StateBuilder::takes($behaviour::class, $started));
    }
}
