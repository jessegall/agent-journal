<?php

declare(strict_types=1);

namespace Domain\Skills\States;

use App\Engine\Drivers\HookCall;
use App\Engine\Options\Some;
use App\Engine\Settings\Settings;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\Behaviours\ToolUseCountdown;
use App\Engine\States\Contracts\ToolUseCounter;
use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\Scripting\AgentRecipient;
use Domain\Skills\Events\SkillDeleted;
use Domain\Skills\Events\SkillRead;
use Override;

/**
 * Holds an agent's tools after a few uses until it read the skills its pins require; it leaves after the last read, and
 * the next session replaces the list.
 */
#[State(AgentRecipient::class, 'skills.read', uniqueBy: new Some([]))]
final class ReadSkillsState extends ActorState implements ToolUseCounter
{
    /**
     * The required skills the agent has not read yet.
     *
     * @var list<string>
     */
    public array $unreadIds = [];

    /**
     * The tools the agent used since the session started.
     */
    public int $toolUses = 0;

    public function __construct(private readonly Settings $settings) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function behaviours(): array
    {
        $limit = $this->settings->numberOf(SkillsRootState::TOOL_USES_BEFORE_READING);

        return [
            new ToolUseCountdown($this, $limit, __('skills.states.read.refusal')),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function combine(ActorState $incoming): void
    {
        if ($incoming instanceof self) {
            $this->unreadIds = $incoming->unreadIds;
            $this->toolUses = 0;
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isFinished(): bool
    {
        return $this->unreadIds === [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isCounting(): bool
    {
        return $this->unreadIds !== [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function countedToolUses(): int
    {
        return $this->toolUses;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function countToolUse(): void
    {
        $this->toolUses++;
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

    // ----------[ Events ]----------

    /**
     * Lets go of a skill the agent read.
     *
     * @param  SkillRead  $event
     * @return list<never>
     */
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
     * Lets go of the skill.
     */
    private function forget(string $skillId): void
    {
        $this->unreadIds = array_values(array_diff($this->unreadIds, [$skillId]));
    }
}
