<?php

declare(strict_types=1);

namespace Domain\Skills\States;

use App\Engine\Drivers\HookCall;
use App\Engine\Options\Some;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\Behaviours\ToolUseCountdown;
use App\Engine\States\Concerns\CountsToolUses;
use App\Engine\States\ContextLine;
use App\Engine\States\Contracts\ToolUseCounter;
use App\Engine\States\Enums\HookType;
use App\Engine\States\StateResponse;
use Domain\Core\Agents\AgentActorType;
use Domain\Skills\Events\SkillDeleted;
use Domain\Skills\Events\SkillRead;
use Domain\Skills\Support\ToolSkillReader;
use Generator;
use Override;

/**
 * Holds an agent's tools after a few uses until it read the skills it has to, and at once the tools that require one of
 * them; it leaves after the last read, and the next session replaces the list.
 */
#[State(AgentActorType::class, 'skills.read', uniqueBy: new Some([]))]
final class ReadSkillsState extends ActorState implements ToolUseCounter
{
    use CountsToolUses;

    /**
     * From how few tool uses left the agent is reminded of them.
     */
    private const int USES_LEFT_TOLD = 2;

    /**
     * The required skills the agent has not read yet.
     *
     * @var list<string>
     */
    public array $unreadIds = [];

    /**
     * Whether the agent was shown what to read; after that it only sees the tool uses it has left.
     */
    public bool $isAnnounced = false;

    public function __construct(private readonly Settings $settings, private readonly ToolSkillReader $toolSkills) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function behaviours(): array
    {
        $reason = __('skills.prompts.read_first', ['skills' => $this->namedSkills()]);

        return [new ToolUseCountdown($this, $this->limit(), $reason)];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function combine(ActorState $incoming): void
    {
        if ($incoming instanceof self) {
            $this->unreadIds = array_values(array_unique([...$this->unreadIds, ...$incoming->unreadIds]));

            $this->restartToolUses();

            $this->isAnnounced = false;
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isFinished(): bool
    {
        return ! $this->isCounting();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isCounting(): bool
    {
        return $this->unreadIds !== [];
    }

    // ----------[ Hooks ]----------

    /**
     * Lets go of the list when a new session starts; the root gives the new session its own.
     *
     * @param  HookCall  $call
     * @return list<never>
     */
    #[Hook(HookType::SessionStarted)]
    public function onSessionStarted(HookCall $call): array
    {
        $this->unreadIds = [];

        return [];
    }

    /**
     * Refuses a tool whose skill was not read, with how to read it.
     *
     * @param  HookCall  $call
     * @return list<StateResponse>
     */
    #[Hook(HookType::ToolRequested, includesSubagents: false)]
    public function onToolRequested(HookCall $call): array
    {
        foreach ($this->toolSkills->skillFor($call)->filter(in_array(?, $this->unreadIds, true)) as $skillId) {
            return [StateResponse::deny(__('skills.prompts.read_for_tool', ['skill' => $skillId]))];
        }

        return [];
    }

    /**
     * Shows the agent once what to read and within how many tool uses, and then only when it has two or fewer left.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, ContextLine>
     */
    #[Hook(HookType::ToolFinished, includesSubagents: false)]
    public function onToolFinished(HookCall $call): Generator
    {
        if (! $this->isCounting()) {
            return;
        }

        $usesLeft = max(0, $this->limit() - $this->toolUses);

        $values = [
            'skills' => $this->namedSkills(),
            'left' => $usesLeft,
        ];

        if (! $this->isAnnounced) {
            $this->isAnnounced = true;

            yield new ContextLine(__('skills.prompts.read_within', $values));

            return;
        }

        if ($usesLeft <= self::USES_LEFT_TOLD && $this->startsNewCount()) {
            yield new ContextLine(__('skills.prompts.read_uses_left', $values));
        }
    }

    // ----------[ Events ]----------

    /**
     * Lets go of a skill the agent read.
     *
     * @param  SkillRead  $event
     * @return list<never>
     */
    #[ForActor('readerId')]
    public function onSkillRead(SkillRead $event): array
    {
        if ($event->readerId === $this->actorId) {
            $this->forget($event->skillId);
        }

        return [];
    }

    /**
     * Lets go of a skill that was deleted.
     *
     * @param  SkillDeleted  $event
     * @return list<never>
     */
    public function onSkillDeleted(SkillDeleted $event): array
    {
        $this->forget($event->skillId);

        return [];
    }

    // ----------[ Internals ]----------

    /**
     * How many tools the agent may use before it has to read the skills.
     */
    private function limit(): int
    {
        return $this->settings->numberOf(SkillsRootState::TOOL_USES_BEFORE_READING);
    }

    /**
     * The ids of the skills to read, as the agent gives them to its tool.
     */
    private function namedSkills(): string
    {
        return implode(', ', $this->unreadIds);
    }

    /**
     * Lets go of the skill.
     */
    private function forget(string $skillId): void
    {
        $this->unreadIds = array_values(array_diff($this->unreadIds, [$skillId]));
    }
}
