<?php

declare(strict_types=1);

namespace Domain\Skills\States;

use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\StaleAfter;
use App\Engine\States\Attributes\State;
use App\Engine\States\Contracts\StateBuilder;
use App\Engine\States\Contracts\ToolRuleSource;
use App\Engine\States\Data\RefusedCommandData;
use App\Engine\States\Data\SharedRefusalData;
use App\Engine\States\Data\ToolRuleData;
use App\Engine\States\Dto\ToolCaller;
use App\Engine\States\Enums\HookType;
use App\Engine\States\Enums\ToolRuleType;
use App\Engine\States\StartWithHook;
use App\Engine\Triggers\Events\WordsShown;
use Domain\Core\Agents\AgentActorType;
use Domain\Skills\Events\SkillCreated;
use Domain\Skills\Events\SkillDeleted;
use Domain\Skills\Events\SkillPublished;
use Domain\Skills\Events\SkillRead;
use Domain\Skills\Events\SkillRestored;
use Domain\Skills\Events\SkillShippedPartsChanged;
use Domain\Skills\Events\SkillTextWritten;
use Domain\Skills\Events\SkillTriggersMatched;
use Domain\Skills\Events\SkillUpdated;
use Domain\Skills\Guards\SkillGuardReader;
use Domain\Skills\Publishing\PinnedSkillReader;
use Domain\Skills\Words\WordSkillReader;
use Generator;
use Override;

/**
 * The state every agent starts with for its skills: it keeps which ones the agent has to read in this session and which
 * it read, and pushes the state that holds its tools until it read them all.
 */
#[State(AgentActorType::class, 'skills.root', isRoot: true)]
#[StaleAfter(
    SkillCreated::class,
    SkillPublished::class,
    SkillUpdated::class,
    SkillTextWritten::class,
    SkillRestored::class,
    SkillShippedPartsChanged::class,
    SkillDeleted::class,
)]
final class SkillsRootState extends ActorState implements ToolRuleSource
{
    /**
     * The setting of how many tools an agent may use before it must read its required skills.
     */
    public const string TOOL_USES_BEFORE_READING = 'skills.tool_uses_before_loading';

    /**
     * The skills the agent has to read in this session: those every session requires, and those it was asked for.
     *
     * @var list<string>
     */
    public array $requiredIds = [];

    /**
     * The skills the agent read in this session.
     *
     * @var list<string>
     */
    public array $readIds = [];

    public function __construct(
        private readonly PinnedSkillReader $pinnedSkills,
        private readonly StateBuilder $states,
        private readonly SkillGuardReader $guards,
        private readonly WordSkillReader $wordSkills,
    ) {}

    /**
     * Refuses each tool that waits for a skill the agent did not read in this session, naming all it has to read.
     *
     * @param  ToolCaller  $caller
     * @return list<ToolRuleData>
     */
    #[Override]
    public function toolRules(ToolCaller $caller): array
    {
        $rules = [];

        foreach ($this->guards->guardsFor($this->actorId, $this->readIds, $this->pendingIds()) as $guard) {
            array_push($rules, ...$guard->rules);
        }

        return $rules;
    }

    // ----------[ Hooks ]----------

    /**
     * Starts both lists over, and pushes the reading of the skills every session requires.
     *
     * @param  HookCall  $call
     * @return list<ActorState>
     */
    #[Hook(HookType::SessionStarted)]
    public function onSessionStarted(HookCall $call): array
    {
        $this->readIds = [];
        $this->requiredIds = $this->pinnedSkills->requiredSkillIdsOf($this->actorId);

        if ($this->requiredIds === []) {
            return [];
        }

        return [$this->readingOf($this->requiredIds)];
    }

    /**
     * Adds the skills that hold the tool back to those the agent has to read, and pushes their reading when some were
     * not read yet.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, StartWithHook>
     */
    #[Hook(HookType::ToolRequested)]
    public function onToolRequested(HookCall $call): Generator
    {
        $moments = $this->momentsOf($call);
        $added = array_diff(array_keys($moments), $this->requiredIds);
        $unread = array_values(array_diff($added, $this->readIds));

        $this->requiredIds = [...$this->requiredIds, ...$added];

        if ($unread !== []) {
            $why = array_intersect_key(self::wordedOf($moments), array_flip($unread));

            yield new StartWithHook($this->readingOf($unread, moments: $why));
        }
    }

    // ----------[ Events ]----------

    /**
     * Keeps that the agent read the skill.
     *
     * @param  SkillRead  $event
     * @return list<never>
     */
    #[ForActor('readerId')]
    public function onSkillRead(SkillRead $event): array
    {
        if ($event->readerId === $this->actorId) {
            $this->readIds = array_values(array_unique([...$this->readIds, $event->skillId]));
        }

        return [];
    }

    /**
     * Has the agent read the skills the words it was shown ask for, unless it read them or has them to read already.
     *
     * @param  WordsShown  $event
     * @return list<ActorState>
     */
    #[ForActor('actorId')]
    public function onWordsShown(WordsShown $event): array
    {
        if ($event->actorId !== $this->actorId) {
            return [];
        }

        $matches = $this->wordSkills->matchesFor($this->actorId, $event->shown);
        $added = array_diff_key($matches, array_flip([...$this->requiredIds, ...$this->readIds]));

        if ($added === []) {
            return [];
        }

        $ids = array_keys($added);
        $reasons = [];
        $moments = [];

        foreach ($added as $skillId => $match) {
            foreach ($match->word as $word) {
                $reasons[$skillId] = $word;
            }

            if ($match->word->isEmpty()) {
                $moments[$skillId] = __('core.prompts.message_shown');
            }
        }

        $this->requiredIds = [...$this->requiredIds, ...$ids];

        return [$this->readingOf($ids, $reasons, $moments)];
    }

    /**
     * Has the agent read the skills that something which happened to it asks for, unless it read them or has them to read
     * already.
     *
     * @param  SkillTriggersMatched  $event
     * @return list<ActorState>
     */
    #[ForActor('actorId')]
    public function onSkillTriggersMatched(SkillTriggersMatched $event): array
    {
        if ($event->actorId !== $this->actorId) {
            return [];
        }

        $added = array_diff_key($event->moments, array_flip([...$this->requiredIds, ...$this->readIds]));

        if ($added === []) {
            return [];
        }

        $ids = array_keys($added);

        $this->requiredIds = [...$this->requiredIds, ...$ids];

        return [$this->readingOf($ids, moments: $added)];
    }

    /**
     * Lets go of a deleted skill, so a restored one can be asked for again.
     *
     * @param  SkillDeleted  $event
     * @return list<never>
     */
    #[ForActor('waitingActorIds')]
    public function onSkillDeleted(SkillDeleted $event): array
    {
        $this->requiredIds = array_values(array_diff($this->requiredIds, [$event->skillId]));

        return [];
    }

    // ----------[ Internals ]----------

    /**
     * The skills the call waits for, each with when it is asked for: those of the tool's rules and of a shown refusal,
     * without words when no rule here is about it.
     *
     * @param  HookCall  $call
     * @return array<string, Option<string>>
     */
    private function momentsOf(HookCall $call): array
    {
        $shown = $this->guards->skillIdsOf($call->givenRefusalKeys);
        $moments = array_fill_keys($shown, new None());

        foreach ($this->guards->guardsFor($this->actorId, $this->readIds, []) as $guard) {
            foreach ($guard->rules as $rule) {
                $isCommand = $rule->type->is(ToolRuleType::RefusedCommands);
                $isShown = in_array($guard->skillId, $shown, true);

                if (($isCommand && $isShown) || (! $isCommand && $rule->appliesTo($call))) {
                    $moments[$guard->skillId] = self::momentOf($rule, $call);
                }
            }
        }

        return $moments;
    }

    /**
     * The moments that have words, by the id of their skill.
     *
     * @param  array<string, Option<string>>  $moments
     * @return array<string, string>
     */
    private static function wordedOf(array $moments): array
    {
        $worded = array_filter($moments, static fn (Option $moment): bool => $moment->isDefined());

        return array_map(static fn (Option $moment): string => $moment->get(), $worded);
    }

    /**
     * When the rule asks for its skill, for this call; none when it gives no reason.
     *
     * @param  ToolRuleData  $rule
     * @param  HookCall  $call
     * @return Option<string>
     */
    private static function momentOf(ToolRuleData $rule, HookCall $call): Option
    {
        $shared = $rule->type->is(ToolRuleType::RefusedCommands)
            ? Option::fromValue($rule->refusedCommands[0] ?? null)->flatMap(static fn (RefusedCommandData $command): Option => $command->shared)
            : $rule->sharedFor($call);

        return $shared->flatMap(static fn (SharedRefusalData $given): Option => Option::fromArraysValue($given->reasons, 0));
    }

    /**
     * The skills the agent still has to read.
     *
     * @return list<string>
     */
    private function pendingIds(): array
    {
        return array_values(array_diff($this->requiredIds, $this->readIds));
    }

    /**
     * The state in which the agent reads the skills.
     *
     * @param  list<string>  $skillIds
     * @param  array<string, string>  $reasons  the word that asked for a skill, by its id
     * @param  array<string, string>  $moments  when a tool asked for a skill, by its id
     * @return ActorState
     */
    private function readingOf(array $skillIds, array $reasons = [], array $moments = []): ActorState
    {
        return $this->states->build(ReadSkillsState::class, [
            'unreadIds' => $skillIds,
            'reasons' => $reasons,
            'moments' => $moments,
        ], $this->actorId);
    }
}
