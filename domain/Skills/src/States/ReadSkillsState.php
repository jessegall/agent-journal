<?php

declare(strict_types=1);

namespace Domain\Skills\States;

use App\Engine\Drivers\HookCall;
use App\Engine\Options\Option;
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
use App\Engine\States\Data\SharedRefusalData;
use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\AgentActorType;
use Domain\Skills\Events\SkillDeleted;
use Domain\Skills\Events\SkillRead;
use Generator;
use Illuminate\Support\Str;
use Override;

/**
 * Holds an agent's tools after a few uses until it read the skills it has to; it leaves after the last read, and the
 * next session replaces the list.
 */
#[State(AgentActorType::class, 'skills.read', uniqueBy: new Some([]))]
final class ReadSkillsState extends ActorState implements ToolUseCounter
{
    use CountsToolUses;

    /**
     * From how few tool uses left the agent is reminded of them.
     */
    private const int USES_LEFT_NOTED = 2;

    /**
     * The required skills the agent has not read yet.
     *
     * @var list<string>
     */
    public array $unreadIds = [];

    /**
     * The word of a message that asked for a skill, by the id of the skill.
     *
     * @var array<string, string>
     */
    public array $reasons = [];

    /**
     * When a tool asked for a skill, such as before a file is written, by the id of the skill.
     *
     * @var array<string, string>
     */
    public array $moments = [];

    /**
     * Whether the agent was shown what to read; after that it only sees the tool uses it has left.
     */
    public bool $isAnnounced = false;

    public function __construct(private readonly Settings $settings) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function behaviours(): array
    {
        $shared = $this->toRead(__('skills.prompts.read_together'));

        return [new ToolUseCountdown($this, $this->limit(), $shared->told(), new Some($shared))];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function combine(ActorState $incoming): void
    {
        if ($incoming instanceof self) {
            $this->unreadIds = array_values(array_unique([...$this->unreadIds, ...$incoming->unreadIds]));
            $this->reasons += $incoming->reasons;
            $this->moments += $incoming->moments;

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

    /**
     * Why the skill is asked for, in a few words a user reads; none for a skill nothing that happened asked for.
     *
     * @param  string  $skillId
     * @return Option<string>
     */
    public function reasonOf(string $skillId): Option
    {
        foreach (Option::fromArraysValue($this->reasons, $skillId) as $word) {
            return new Some(__('skills.notices.because_word', ['word' => $word]));
        }

        return Option::fromArraysValue($this->moments, $skillId)
            ->filter(filled(...))
            ->map(Str::ucfirst(...));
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
     * Shows the agent once what to read and within how many tool uses, and then only when it has two or fewer left.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, ContextLine>
     */
    #[Hook(HookType::ToolFinished)]
    public function onToolFinished(HookCall $call): Generator
    {
        if (! $this->isCounting()) {
            return;
        }

        $usesLeft = max(0, $this->limit() - $this->toolUses);

        $values = [
            'skills' => implode(', ', $this->unreadIds),
            'left' => $usesLeft,
        ];

        if (! $this->isAnnounced) {
            $this->isAnnounced = true;

            yield new ContextLine($this->toRead(__('skills.prompts.read_within', $values))->told());

            return;
        }

        if ($usesLeft <= self::USES_LEFT_NOTED && $this->noteCount()) {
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
    #[ForActor('waitingActorIds')]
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
     * The text with the skills still to read and why, in the words of the messages and the moments of the tools.
     */
    private function toRead(string $text): SharedRefusalData
    {
        $unread = array_flip($this->unreadIds);
        $words = array_unique(array_values(array_intersect_key($this->reasons, $unread)));
        $reasons = array_values(array_unique(array_values(array_intersect_key($this->moments, $unread))));

        if ($words !== []) {
            $quoted = array_map(static fn (string $word): string => "\"{$word}\"", $words);

            $reasons[] = __('skills.prompts.message_says', ['words' => implode(', ', $quoted)]);
        }

        return new SharedRefusalData($text, $this->unreadIds, $reasons);
    }

    /**
     * Lets go of the skill.
     */
    private function forget(string $skillId): void
    {
        $this->unreadIds = array_values(array_diff($this->unreadIds, [$skillId]));
    }
}
