<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\Seeding;

use App\Agents\Contracts\HookInput;
use App\Agents\Models\AgentSession;
use App\Deprecated\Drivers\Hooks\DriverCapability;
use App\Deprecated\Drivers\Hooks\Enums\RewriteSupport;
use App\Deprecated\Projects\Contracts\Work\StackTransaction;
use App\Deprecated\States\AgentState;
use App\Deprecated\States\Concerns\ResolvesTargetStacks;
use App\Deprecated\States\Contracts\FrameFactory;
use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\States\Engine\StatePush;
use App\Deprecated\States\Frames\Frame;
use App\Deprecated\States\HookReply;
use App\Deprecated\States\StackAccess;
use Closure;
use PHPUnit\Framework\Assert;
use Tests\Deprecated\Support\Seeding\StateStack;
use Tests\Deprecated\Support\Seeding\StateHandle;

/**
 * A state of a test on the real stack of an agent's session: pushed through the stack machinery inside the real
 * transaction under the agent's authority, or followed where a command already put it, bound to its one frame and
 * handed to the test's scope.
 */
trait PushesStates
{
    use ResolvesTargetStacks;

    /**
     * Pushes the state onto the stack of the agent of this name, or of the session or target given, as the stack
     * machinery pushes it; stateOn() then reaches the frame the push left, a new one or the one it reused.
     */
    public function pushState(string|AgentSession|StackTarget $on, AgentState $state): self
    {
        $target = $this->stackTargetOf($on);

        $this->requests->during(
            fn () => $this->requests->asAgent($target->agentId, $target->sessionId),
            fn () => $this->app->make(StackTransaction::class)->run(
                fn () => $this->putFixtureStateOn($target, $state),
            ),
        );

        return $this;
    }

    private function putFixtureStateOn(StackTarget $target, AgentState $state): void
    {
        $this->app->make(StackAccess::class)->assertTargetGranted($target);
        $record = self::lockedStackOf($target)->get();
        $this->app->make(StatePush::class)->push($target, $record, $state);
    }

    /**
     * The one frame of the state on the stack, pushed by the test or by a command, such as the work state a started
     * task pushes, handed to the scope bound to that frame.
     *
     * @param  Closure(StateHandle): mixed  $scope
     */
    public function stateOn(string|AgentSession|StackTarget $on, AgentState $state, Closure $scope): self
    {
        $scope($this->stateHandle(new StateStack($this->app, $this->stackTargetOf($on)), $state));

        return $this;
    }

    /**
     * The session's stack holds no frame of the state's type and subject, live or finished.
     */
    public function assertNoFrame(string|AgentSession|StackTarget $on, AgentState $state): self
    {
        $sought = $this->app->make(FrameFactory::class)->frameOf($state);
        $frames = array_filter(
            new StateStack($this->app, $this->stackTargetOf($on))->stack()->frames(),
            fn (Frame $frame) => $frame->isFor($sought),
        );

        Assert::assertSame([], array_values($frames), "The stack holds a {$sought->typeKey} frame.");

        return $this;
    }

    /**
     * Sends one hook through the session's state machine as its agent and returns the answer its stack gave.
     */
    public function replyHook(
        string|AgentSession|StackTarget $on,
        HookInput $input,
        DriverCapability $driver,
    ): HookReply {
        return $this->requests->replyHook($this->stackTargetOf($on), $input, $driver);
    }

    /**
     * The stack target of the agent of this name, of the session or the target itself.
     */
    private function stackTargetOf(string|AgentSession|StackTarget $on): StackTarget
    {
        return match (true) {
            is_string($on) => $this->sessionOf($on)->target,
            $on instanceof AgentSession => $on->target,
            default => $on,
        };
    }

    private function stateHandle(StateStack $stack, AgentState $state): StateHandle
    {
        $frameId = $stack->onlyFrameOf($state)->id;

        return new StateHandle(
            $this->app,
            $this->requests,
            $stack,
            $state,
            $frameId,
            self::testDriver(),
        );
    }

    /**
     * The driver a state test answers hooks for: prompts, shell lines, file edits, finished tools and stops, rewrites
     * without approval.
     */
    public static function testDriver(): DriverCapability
    {
        return new DriverCapability(
            'Test driver',
            'session start, compaction, prompt, pre-tool, post-tool and stop replies',
            [
                'onSessionStarted',
                'onContextCompacted',
                'onPromptSubmitted',
                'onShellCommandRequested',
                'onFileEditRequested',
                'onToolFinished',
                'onSkillLoaded',
                'onStopRequested',
            ],
            RewriteSupport::WithoutApproval,
        );
    }
}
