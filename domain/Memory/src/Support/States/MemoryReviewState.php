<?php

declare(strict_types=1);

namespace Domain\Memory\Support\States;

use App\Actors\ActorReference;
use App\Agents\Dtos\AgentText;
use App\Agents\Inputs\ContextCompacted;
use App\Agents\Inputs\FileEditRequested;
use App\Agents\Inputs\PromptSubmitted;
use App\Agents\Inputs\ShellCommandRequested;
use App\Agents\Inputs\StopRequested;
use App\Agents\Inputs\ToolFinished;
use App\Agents\Inputs\ToolRequested;
use App\States\AgentState;
use App\States\Attributes\StateType;
use App\States\Behaviors\PreventsToolUse;
use App\States\Contracts\Events\Event;
use App\States\Contracts\Work\BaseState;
use App\States\Contracts\Work\InstructingState;
use App\States\Contracts\Work\SubjectState;
use App\States\Contracts\Work\UniqueState;
use App\States\Contracts\Work\WaitingState;
use App\States\Decisions\ContextLine;
use App\States\Decisions\StateReplyDecision;
use App\States\References\SubjectReference;
use App\States\StartPayloads\SessionStart;
use App\Support\Inputs\Data\HookIdentity;
use Domain\Memory\Events\MemoryWeighed;
use Domain\Memory\Resolvers\HeldMemoryResolver;
use Generator;

/**
 * Holds the agent to weigh its memories when its context fills past 50, 80 and 90 percent: from the hook that crosses a
 * mark it may use only a few more tools, fewer at each mark, before it must weigh them with memories_weigh. A jump
 * opens only the highest mark crossed; a compaction starts the marks again. An agent with no memories is never held.
 *
 * @deprecated
 */
#[StateType('memory.review', schemaVersion: 1)]
final class MemoryReviewState extends AgentState implements BaseState, InstructingState, SubjectState, UniqueState, WaitingState
{
    /**
     * Each mark, in percent of the context, with the tools the agent may still use after crossing it.
     */
    private const array TOOLS_AFTER_MARK = [
        50 => 10,
        80 => 5,
        90 => 2,
    ];

    private const string WEIGH_TOOL = 'memories_weigh';

    private readonly string $agentId;

    private readonly string $sessionId;

    /**
     * The highest mark the agent already weighed its memories at in this context.
     */
    private int $weighedMark = 0;

    /**
     * The mark waiting on a weighing; nought when none waits.
     */
    private int $openMark = 0;

    private int $percent = 0;

    private int $toolsLeft = 0;

    /**
     * Whether the agent was told of the open mark yet.
     */
    private bool $isAnnounced = false;

    public function __construct(SessionStart $start)
    {
        $this->agentId = $start->target->agentId;
        $this->sessionId = $start->target->sessionId;
    }

    public function subject(): SubjectReference
    {
        return new SubjectReference($this->sessionId, 0);
    }

    public function isWaitingOnAgent(): bool
    {
        return $this->openMark > 0;
    }

    public function instruction(): AgentText
    {
        if ($this->mustActNow()) {
            return $this->actNowText();
        }

        return $this->weighText();
    }

    public function listensTo(Event $event): bool
    {
        return ! $event instanceof MemoryWeighed || $event->owner->isSameAs(ActorReference::forAgent($this->agentId));
    }

    public function behaviours(): array
    {
        return [new PreventsToolUse(fn (): int => $this->toolsLeft, $this->actNowText(...), $this->passesTool(...))];
    }

    // ----------[ Hooks ]----------

    public function onToolRequested(ToolRequested $input): void
    {
        $this->observe($input->identity());
    }

    public function onShellCommandRequested(ShellCommandRequested $input): void
    {
        $this->observe($input->identity());
    }

    public function onFileEditRequested(FileEditRequested $input): void
    {
        $this->observe($input->identity());
    }

    /**
     * @return Generator<int, ContextLine|StateReplyDecision>
     */
    public function onToolFinished(ToolFinished $input): Generator
    {
        $this->observe($input->identity());

        if ($this->isWaitingOnAgent()) {
            $this->toolsLeft = max(0, $this->toolsLeft - 1);
        }

        if ($this->needsAnnouncing()) {
            $this->isAnnounced = true;

            yield new ContextLine($this->weighText());
        }

        yield StateReplyDecision::delegate();
    }

    /**
     * @return Generator<int, ContextLine|StateReplyDecision>
     */
    public function onPromptSubmitted(PromptSubmitted $input): Generator
    {
        $this->observe($input->identity());

        if ($this->needsAnnouncing()) {
            $this->isAnnounced = true;

            yield new ContextLine($this->weighText());
        }

        yield StateReplyDecision::delegate();
    }

    public function onStopRequested(StopRequested $input): StateReplyDecision
    {
        $this->observe($input->identity());

        if (! $this->needsAgentToWeigh($input)) {
            return StateReplyDecision::delegate();
        }

        return StateReplyDecision::deny($this->actNowText());
    }

    /**
     * A compaction empties the context, so the marks start again.
     */
    public function onContextCompacted(ContextCompacted $input): StateReplyDecision
    {
        $this->weighedMark = 0;
        $this->openMark = 0;
        $this->percent = 0;
        $this->isAnnounced = false;

        return StateReplyDecision::delegate();
    }

    // ----------[ Events ]----------

    /**
     * The agent weighed its memories: the open mark is done.
     */
    public function onMemoryWeighed(MemoryWeighed $event): void
    {
        if ($this->isWaitingOnAgent()) {
            $this->weighedMark = $this->openMark;
            $this->openMark = 0;
        }
    }

    // ----------[ Internals ]----------

    /**
     * Notes how full the context is and opens the highest mark it crossed past the last one weighed or open.
     */
    private function observe(HookIdentity $hook): void
    {
        if ($hook->contextPercent === null) {
            return;
        }

        $this->percent = $hook->contextPercent;
        $crossed = $this->crossedMark();

        if (! $this->needsReviewAt($crossed)) {
            return;
        }

        $allowance = self::TOOLS_AFTER_MARK[$crossed];
        $this->toolsLeft = $this->toolsLeftWithin($allowance);
        $this->openMark = $crossed;
        $this->isAnnounced = false;
    }

    /**
     * The tools left after a new mark: its allowance, or fewer when an earlier mark already left fewer.
     */
    private function toolsLeftWithin(int $allowance): int
    {
        if (! $this->isWaitingOnAgent()) {
            return $allowance;
        }

        return min($this->toolsLeft, $allowance);
    }

    private function crossedMark(): int
    {
        $crossed = 0;

        foreach (array_keys(self::TOOLS_AFTER_MARK) as $mark) {
            if ($this->hasCrossed($mark)) {
                $crossed = $mark;
            }
        }

        return $crossed;
    }

    private function hasMemories(): bool
    {
        $agent = ActorReference::forAgent($this->agentId);

        return HeldMemoryResolver::of($agent)->resolve()->isNotEmpty();
    }

    private function needsAnnouncing(): bool
    {
        return $this->isWaitingOnAgent() && ! $this->isAnnounced;
    }

    private function passesTool(FileEditRequested|ShellCommandRequested|ToolRequested $input): bool
    {
        return ! $this->isWaitingOnAgent() || PreventsToolUse::isReadOnly($input)
            || ($input instanceof ToolRequested && $input->operation->name === self::WEIGH_TOOL);
    }

    private function mustActNow(): bool
    {
        return $this->isWaitingOnAgent() && $this->toolsLeft === 0;
    }

    private function weighText(): AgentText
    {
        return AgentText::of('memory.review', ['percent' => $this->percent, 'left' => $this->toolsLeft]);
    }

    private function actNowText(): AgentText
    {
        return AgentText::of('memory.review_now', ['percent' => $this->percent]);
    }

    private function needsAgentToWeigh(StopRequested $input): bool
    {
        return $this->isWaitingOnAgent() && ! $input->stop->isAfterRefusedStop;
    }

    private function needsReviewAt(int $mark): bool
    {
        return $mark > max($this->weighedMark, $this->openMark) && $this->hasMemories();
    }

    private function hasCrossed(int $mark): bool
    {
        return $this->percent >= $mark;
    }
}
