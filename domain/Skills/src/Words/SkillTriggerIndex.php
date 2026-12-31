<?php

declare(strict_types=1);

namespace Domain\Skills\Words;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Triggers\Contracts\ActorTrigger;
use App\Engine\Triggers\Contracts\BeforeTool;
use App\Engine\Triggers\Contracts\NamesMoment;
use App\Engine\Triggers\Contracts\TargetedTrigger;
use App\Engine\Triggers\Data\BeforeFileWriteConditionData;
use App\Engine\Triggers\Data\BeforeJournalToolConditionData;
use App\Engine\Triggers\Data\MessageShownConditionData;
use App\Engine\Triggers\Data\MessageWordConditionData;
use App\Engine\Triggers\Data\TriggerConditionData;
use App\Engine\Triggers\Dto\MessageFacts;
use App\Engine\Triggers\Dto\TriggerFacts;
use App\Engine\Triggers\Enums\MessageFeature;
use App\Engine\Triggers\Enums\MessageSender;
use App\Engine\Triggers\MessageShown;
use App\Engine\Triggers\MessageWord;
use App\Engine\Triggers\SpokenWords;
use App\Engine\Triggers\TriggerConditionFactory;
use App\Engine\Triggers\TriggerRegistry;
use Domain\Skills\Dto\SkillEventMatch;
use Domain\Skills\Dto\SkillWordMatch;
use Domain\Skills\Models\Skill;
use Domain\Skills\Support\ToolSkillReader;
use Illuminate\Cache\CacheManager;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Collection;

/**
 * Keeps which skills the words of a message ask for and which tools wait for a skill, built once and built anew after a
 * skill changed.
 *
 * @phpstan-type WordEntry array{
 *     skill: string,
 *     name: string,
 *     shipped: ?string,
 *     word: string,
 *     phrase: string,
 *     senders: list<string>,
 *     features: list<string>,
 *     onlyFor: ?string,
 * }
 * @phpstan-type ShownEntry array{
 *     skill: string,
 *     name: string,
 *     shipped: ?string,
 *     word: ?string,
 *     senders: list<string>,
 *     features: list<string>,
 *     onlyFor: ?string,
 * }
 * @phpstan-type EventEntry array{skill: string, shipped: ?string, row: array<string, mixed>, onlyFor: ?string}
 * @phpstan-type Guard array{tools: list<string>, endings: list<string>, rows: list<array<string, mixed>>}
 * @phpstan-type SkillIndex array{
 *     words: array<string, list<WordEntry>>,
 *     guards: array<string, array<string, Guard>>,
 *     events: array<string, list<EventEntry>>,
 *     shown: list<ShownEntry>,
 * }
 */
#[Scoped]
final readonly class SkillTriggerIndex
{
    /**
     * The cache key of how often the skills changed.
     */
    private const string VERSION_KEY = 'skill-triggers:version';

    /**
     * What the guards that hold for every agent stand under.
     */
    private const string EVERY_AGENT = 'every-agent';

    /**
     * How long an index is kept at most, in seconds.
     */
    private const int KEPT_SECONDS_LIMIT = 86_400;

    /**
     * How many skills one read of the build takes.
     */
    private const int ROWS_AT_ONCE_LIMIT = 500;

    public function __construct(
        private CacheManager $cache,
        private MessageWord $trigger,
        private MessageShown $shown,
        private TriggerRegistry $triggers,
        private ToolSkillReader $toolSkills,
        private TriggerConditionFactory $conditions,
    ) {}

    /**
     * The skills the shown messages ask for, by their id, each once.
     *
     * @param  string  $actorId
     * @param  list<MessageFacts>  $shown
     * @return array<string, SkillWordMatch>
     */
    public function matching(string $actorId, array $shown): array
    {
        $entries = $this->index()['words'];
        $wordless = $this->index()['shown'];
        $found = [];

        foreach ($shown as $facts) {
            foreach ($facts->words->distinct() as $word) {
                foreach ($entries[$word] ?? [] as $entry) {
                    $isTheirs = $entry['onlyFor'] === null || $entry['onlyFor'] === $actorId;

                    if ($isTheirs && ! isset($found[$entry['skill']]) && $this->isMet($facts, $entry)) {
                        $found[$entry['skill']] = self::matchOf($entry);
                    }
                }
            }

            foreach ($wordless as $entry) {
                $isTheirs = $entry['onlyFor'] === null || $entry['onlyFor'] === $actorId;

                if ($isTheirs && ! isset($found[$entry['skill']]) && $this->isShown($facts, $entry)) {
                    $found[$entry['skill']] = self::matchOf($entry);
                }
            }
        }

        return $found;
    }

    /**
     * Whether some skill is read when the trigger of the key happens.
     */
    public function waitsFor(string $key): bool
    {
        return isset($this->index()['events'][$key]);
    }

    /**
     * The skills that are read when what the facts say happens, each with the words of it.
     *
     * @param  string  $key
     * @param  TriggerFacts  $facts
     * @return list<SkillEventMatch>
     */
    public function happening(string $key, TriggerFacts $facts): array
    {
        $entries = $this->index()['events'][$key] ?? [];
        $found = [];

        foreach ($entries as $entry) {
            $isTheirs = $entry['onlyFor'] === null || $entry['onlyFor'] === $facts->actorId;

            if ($isTheirs && ! isset($found[$entry['skill']])) {
                foreach ($this->metBy($facts, $this->conditions->saved($entry['row'])) as $moment) {
                    $found[$entry['skill']] = new SkillEventMatch(
                        $entry['skill'],
                        Option::fromValue($entry['shipped']),
                        $moment,
                    );
                }
            }
        }

        return array_values($found);
    }

    /**
     * What holds a tool back for the agent, by the id of the skill to read first: the tools of the journal, the endings
     * of written files, and the rows of every other condition.
     *
     * @param  string  $actorId
     * @return array<string, Guard>
     */
    public function guardedFor(string $actorId): array
    {
        $guards = $this->index()['guards'];
        $shared = $guards[self::EVERY_AGENT] ?? [];

        return array_merge_recursive($shared, $guards[$actorId] ?? []);
    }

    /**
     * Has the next message and tool build the index anew.
     */
    public function forget(): void
    {
        $this->cache->increment(self::VERSION_KEY);
    }

    /**
     * The index of the skills as they are now; the cache holds no objects.
     *
     * @return SkillIndex
     */
    private function index(): array
    {
        $version = (int) $this->cache->get(self::VERSION_KEY, 0);

        return $this->cache->memo()->remember(
            "skill-triggers:index:{$version}",
            self::KEPT_SECONDS_LIMIT,
            $this->built(...),
        );
    }

    /**
     * The words and the guarded tools of every published skill that says when to read it.
     *
     * @return SkillIndex
     */
    private function built(): array
    {
        $columns = ['id', 'name', 'shipped_key', 'triggers', 'offered_digests'];
        $toolsByKey = $this->toolSkills->toolsByKey();

        $index = [
            'words' => [],
            'guards' => [],
            'events' => [],
            'shown' => [],
        ];

        foreach (Skill::offeredQuery()->readable()->select($columns)->lazyById(self::ROWS_AT_ONCE_LIMIT) as $skill) {
            foreach ($skill->savedTriggers() as $saved) {
                if ($saved->condition instanceof MessageWordConditionData) {
                    self::add($index['words'], $skill, $saved->condition, $saved->onlyFor);
                } elseif ($saved->condition instanceof MessageShownConditionData) {
                    $index['shown'][] = self::shownOf($skill, $saved->condition, $saved->onlyFor);
                } elseif ($this->holdsBack($saved->condition)) {
                    $owner = $saved->onlyFor->getOrElse(self::EVERY_AGENT);

                    $index['guards'][$owner] ??= [];

                    self::addGuard($index['guards'][$owner], $skill, $saved->condition);
                } elseif ($this->happens($saved->condition)) {
                    $index['events'][$saved->condition->key][] = self::eventOf($skill, $saved->condition, $saved->onlyFor);
                }
            }

            foreach (self::conditionsNotShippedYet($skill, $toolsByKey) as $condition) {
                $index['guards'][self::EVERY_AGENT] ??= [];

                self::addGuard($index['guards'][self::EVERY_AGENT], $skill, $condition);
            }
        }

        return $index;
    }

    /**
     * Whether the trigger of the condition holds a tool back, and the condition names one it may hold back.
     */
    private function holdsBack(TriggerConditionData $condition): bool
    {
        foreach ($this->triggers->find($condition->key) as $trigger) {
            return $trigger instanceof BeforeTool
                && ($trigger instanceof TargetedTrigger || $trigger->rules($condition, $condition->key) !== []);
        }

        return false;
    }

    /**
     * Whether the trigger of the condition happens to an actor, and the condition can name the moment.
     */
    private function happens(TriggerConditionData $condition): bool
    {
        return $condition instanceof NamesMoment
            && $this->triggers->find($condition->key)
                ->filter(static fn (object $trigger): bool => $trigger instanceof ActorTrigger)
                ->isDefined();
    }

    /**
     * The moment of the condition, when the facts meet it.
     *
     * @param  TriggerFacts  $facts
     * @param  TriggerConditionData  $condition
     * @return Option<string>
     */
    private function metBy(TriggerFacts $facts, TriggerConditionData $condition): Option
    {
        if (! $condition instanceof NamesMoment) {
            return new None();
        }

        return $this->triggers->find($condition->key)
            ->filter(static fn (object $trigger): bool => $trigger instanceof ActorTrigger
                && $trigger->matches($facts, $condition))
            ->map(static fn (): string => $condition->momentPrompt());
    }

    /**
     * The entry of a skill that is read when the trigger of the condition happens.
     *
     * @param  Skill  $skill
     * @param  TriggerConditionData  $condition
     * @param  Option<string>  $onlyFor
     * @return EventEntry
     */
    private static function eventOf(
        Skill $skill,
        TriggerConditionData $condition,
        Option $onlyFor = new None(),
    ): array {
        return [
            'skill' => $skill->id,
            'shipped' => $skill->shipped_key,
            'row' => self::rowOf($condition),
            'onlyFor' => $onlyFor->getOrElse(null),
        ];
    }

    /**
     * The condition as the row the index keeps.
     *
     * @param  TriggerConditionData  $condition
     * @return array<string, mixed>
     */
    private static function rowOf(TriggerConditionData $condition): array
    {
        return json_decode($condition->toJson(), true, flags: JSON_THROW_ON_ERROR);
    }

    /**
     * The tools that require a shipped skill whose conditions this version has not written yet.
     *
     * @param  Skill  $skill
     * @param  array<string, list<string>>  $toolsByKey
     * @return list<TriggerConditionData>
     */
    private static function conditionsNotShippedYet(Skill $skill, array $toolsByKey): array
    {
        if ($skill->shipped_key === null || isset($skill->offered_digests[Skill::TRIGGERS_PART])) {
            return [];
        }

        return array_map(
            static fn (string $tool): BeforeJournalToolConditionData => new BeforeJournalToolConditionData($tool),
            $toolsByKey[$skill->shipped_key] ?? [],
        );
    }

    /**
     * Adds what the condition holds back to the skill.
     *
     * @param  array<string, Guard>  $guards
     * @param  Skill  $skill
     * @param  TriggerConditionData  $condition
     * @return void
     */
    private static function addGuard(array &$guards, Skill $skill, TriggerConditionData $condition): void
    {
        $guards[$skill->id] ??= [
            'tools' => [],
            'endings' => [],
            'rows' => [],
        ];

        if ($condition instanceof BeforeJournalToolConditionData) {
            $guards[$skill->id]['tools'][] = $condition->tool;
        } elseif ($condition instanceof BeforeFileWriteConditionData) {
            array_push($guards[$skill->id]['endings'], ...$condition->dotted());
        } else {
            $guards[$skill->id]['rows'][] = self::rowOf($condition);
        }
    }

    /**
     * Whether the message meets the entry.
     *
     * @param  MessageFacts  $facts
     * @param  array{phrase: string, senders: list<string>, features: list<string>}  $entry
     * @return bool
     */
    private function isMet(MessageFacts $facts, array $entry): bool
    {
        $senders = new Collection(array_map(MessageSender::from(...), $entry['senders']));

        $features = new Collection(array_map(MessageFeature::from(...), $entry['features']));

        return $this->trigger->matches($facts, new MessageWordConditionData([$entry['phrase']], $senders, $features));
    }

    /**
     * Whether the message meets the entry that names no word.
     *
     * @param  MessageFacts  $facts
     * @param  array{senders: list<string>, features: list<string>}  $entry
     * @return bool
     */
    private function isShown(MessageFacts $facts, array $entry): bool
    {
        $senders = new Collection(array_map(MessageSender::from(...), $entry['senders']));
        $features = new Collection(array_map(MessageFeature::from(...), $entry['features']));

        return $this->shown->matches($facts, new MessageShownConditionData($senders, $features));
    }

    /**
     * The entry of a skill that a message asks for whatever its words.
     *
     * @param  Skill  $skill
     * @param  MessageShownConditionData  $condition
     * @param  Option<string>  $onlyFor
     * @return ShownEntry
     */
    private static function shownOf(
        Skill $skill,
        MessageShownConditionData $condition,
        Option $onlyFor = new None(),
    ): array {
        return [
            'skill' => $skill->id,
            'name' => $skill->name,
            'shipped' => $skill->shipped_key,
            'word' => null,
            'senders' => $condition->senders->map(static fn (MessageSender $sender): string => $sender->value)->values()->all(),
            'features' => $condition->features->map(static fn (MessageFeature $feature): string => $feature->value)->values()->all(),
            'onlyFor' => $onlyFor->getOrElse(null),
        ];
    }

    /**
     * Adds what the condition of the skill asks for, under the longest word of each form.
     *
     * @param  array<string, list<WordEntry>>  $entries
     * @param  Skill  $skill
     * @param  MessageWordConditionData  $condition
     * @param  Option<string>  $onlyFor
     * @return void
     */
    private static function add(
        array &$entries,
        Skill $skill,
        MessageWordConditionData $condition,
        Option $onlyFor = new None(),
    ): void {
        $senderValues = $condition->senders->map(static fn (MessageSender $sender): string => $sender->value);
        $featureValues = $condition->features->map(static fn (MessageFeature $feature): string => $feature->value);
        $senders = $senderValues->values()->all();
        $features = $featureValues->values()->all();

        foreach ($condition->words as $word) {
            foreach (SpokenWords::formsOf($word) as $form) {
                foreach (SpokenWords::of($form)->longest() as $key) {
                    $entries[$key][] = [
                        'skill' => $skill->id,
                        'name' => $skill->name,
                        'shipped' => $skill->shipped_key,
                        'word' => $word,
                        'phrase' => $form,
                        'senders' => $senders,
                        'features' => $features,
                        'onlyFor' => $onlyFor->getOrElse(null),
                    ];
                }
            }
        }
    }

    /**
     * The match of the entry.
     *
     * @param  array{skill: string, name: string, shipped: ?string, word: string}  $entry
     * @return SkillWordMatch
     */
    private static function matchOf(array $entry): SkillWordMatch
    {
        return new SkillWordMatch(
            $entry['skill'],
            $entry['name'],
            Option::fromValue($entry['shipped']),
            Option::fromValue($entry['word']),
        );
    }
}
