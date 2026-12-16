<?php

declare(strict_types=1);

namespace Domain\Skills\States;

use App\Engine\Drivers\HookCall;
use App\Engine\Settings\Settings;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\Behaviours\ToolUseCountdown;
use App\Engine\States\ContextAccess;
use App\Engine\States\ContextLine;
use App\Engine\States\Contracts\ContextSource;
use App\Engine\States\Contracts\ToolUseCounter;
use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\Scripting\AgentRecipient;
use Domain\Skills\Events\SkillRead;
use Domain\Skills\Models\Skill;
use Domain\Skills\Publishing\PinnedSkillReader;
use Generator;
use Override;

/**
 * Names the skills an agent must read when a session starts, and holds its tools that may change something, after a
 * few more uses, until it has read each of them in that session.
 */
#[State(AgentRecipient::class, 'skills.root', isRoot: true)]
final class SkillsRootState extends ActorState implements ContextSource, ToolUseCounter
{
    public const string TOOL_USES_BEFORE_READING = 'skills.tool_uses_before_loading';

    /**
     * The ids of the required skills of the version the agent started this session with.
     *
     * @var list<string>
     */
    public array $requiredSkillIds = [];

    /**
     * The ids of the skills the agent read in this session.
     *
     * @var list<string>
     */
    public array $readSkillIds = [];

    /**
     * The tools the agent used while a skill it must read was unread.
     */
    public int $toolUses = 0;

    public function __construct(
        private readonly Settings $settings,
        private readonly PinnedSkillReader $pinnedSkills,
    ) {}

    /**
     * The countdown that holds the agent's tools while a skill it must read is unread.
     *
     * @return list<ToolUseCountdown>
     */
    #[Override]
    public function behaviours(): array
    {
        $limit = $this->settings->numberOf(self::TOOL_USES_BEFORE_READING);

        return [
            new ToolUseCountdown($this, $limit, __('skills.states.root.refusal')),
        ];
    }

    /**
     * Whether a skill the agent must read is still unread in this session.
     */
    #[Override]
    public function isCounting(): bool
    {
        return Skill::query()->whereKey($this->unreadSkillIds())->exists();
    }

    /**
     * The tools the agent used while a skill it must read was unread.
     */
    #[Override]
    public function countedToolUses(): int
    {
        return $this->toolUses;
    }

    /**
     * Counts one more tool use while a skill is unread.
     */
    #[Override]
    public function countToolUse(): void
    {
        $this->toolUses++;
    }

    /**
     * Who may read the skill lines the state gives: everyone who reads the chat.
     */
    #[Override]
    public function contextAccess(): ContextAccess
    {
        return new ContextAccess();
    }

    // ----------[ Hooks ]----------

    /**
     * Takes the required skills of the version the session starts with, forgets what the agent read, and gives one
     * context line per skill it must read.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, ContextLine>
     */
    #[Hook(HookType::SessionStarted)]
    public function onSessionStarted(HookCall $call): Generator
    {
        $this->requiredSkillIds = $this->pinnedSkills->requiredSkillIdsOf($this->actorId);
        $this->readSkillIds = [];
        $this->toolUses = 0;

        foreach ($this->unreadSkills() as $skill) {
            yield new ContextLine(__('skills.states.root.on_session_started.text', [
                'number' => $skill->number,
                'skill' => $skill->name,
                'id' => $skill->id,
            ]));
        }
    }

    // ----------[ Events ]----------

    /**
     * Keeps a skill the agent read, and starts the count again once none waits.
     *
     * @param  SkillRead  $event
     * @return iterable<never>
     */
    public function onSkillRead(SkillRead $event): iterable
    {
        $isOutsideReader = $event->readerId !== $this->actorId;

        if ($isOutsideReader) {
            return [];
        }

        $this->readSkillIds[] = $event->skillId;

        if (! $this->isCounting()) {
            $this->toolUses = 0;
        }

        return [];
    }

    // ----------[ Internals ]----------

    /**
     * The skills that must be read in this session and are not read yet.
     *
     * @return list<Skill>
     */
    private function unreadSkills(): array
    {
        return Skill::query()->whereKey($this->unreadSkillIds())->oldestNumberFirst()->get()->values()->all();
    }

    /**
     * The ids of the skills that must be read in this session and are not read yet.
     *
     * @return list<string>
     */
    private function unreadSkillIds(): array
    {
        return array_values(array_diff($this->requiredSkillIds, $this->readSkillIds));
    }
}
