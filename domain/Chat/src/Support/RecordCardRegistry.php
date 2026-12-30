<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\UserPermissions;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\DomainModel;
use App\Engine\Domains\JournalClass;
use App\Engine\Domains\QueryLimit;
use App\Engine\Options\Option;
use App\Engine\Records\Contracts\ReloadSignalReader;
use App\Engine\Records\RecordReference;
use App\Http\Attributes\DataResolver;
use App\Http\Menus\RecordMenu;
use Domain\Chat\Attributes\CardOf;
use Domain\Chat\Contracts\RecordCard;
use Domain\Chat\Data\RecordCardData;
use Domain\Chat\Exceptions\RecordCardConflict;
use Illuminate\Container\Attributes\Scoped;

/**
 * The card of every type of record a running domain gives one for, and the cards of the records themselves.
 */
#[Scoped]
final readonly class RecordCardRegistry
{
    /**
     * The card classes by the type of their record.
     *
     * @var array<string, JournalClass<RecordCard>>
     */
    private array $cards;

    /**
     * The models by the type of their record.
     *
     * @var array<string, class-string<DomainModel>>
     */
    private array $models;

    public function __construct(
        Journal $journal,
        private ReloadSignalReader $reloadSignals,
        private UserPermissions $permissions,
    ) {
        $types = [];

        foreach ($journal->models()->all() as $model) {
            $types[$model->name] = $model->recordType->get();
        }

        $cards = $journal->extensions()->implementing(RecordCard::class);
        $ofTypes = [];

        foreach ($cards->keyedBy(CardOf::class, 'model', RecordCardConflict::twoCards(...)) as $model => $card) {
            $ofTypes[$types[$model]] = $card;
        }

        $this->cards = $ofTypes;
        $this->models = array_flip($types);
    }

    /**
     * The card of the record's type; none for a type no domain gives one for.
     *
     * @param  RecordReference  $record
     * @return Option<RecordCard>
     */
    public function cardOf(RecordReference $record): Option
    {
        return Option::fromArraysValue($this->cards, $record->type)->map(
            static fn (JournalClass $card): RecordCard => $card->make(),
        );
    }

    /**
     * The cards of the records, by the text of their reference; a record that is gone or whose type has no card has none.
     *
     * @param  list<RecordReference>  $records
     * @return array<string, RecordCardData>
     */
    public function cardsOf(array $records): array
    {
        $cards = [];

        foreach ($this->cards as $type => $card) {
            foreach (array_chunk(self::idsOfType($type, $records), QueryLimit::RECORD_LIMIT) as $recordIds) {
                $cards = [...$cards, ...self::cardsOfType($type, $card->make()->cardsOf($recordIds))];
            }
        }

        return $cards;
    }

    /**
     * The cards of the records the viewer may see, by the text of their reference; each type read at once.
     *
     * @param  list<RecordReference>  $records
     * @param  Actor  $viewer
     * @return array<string, RecordCardData>
     */
    public function cardsSeenBy(array $records, Actor $viewer): array
    {
        $cards = [];

        foreach ($this->cards as $type => $card) {
            $recordIds = self::idsOfType($type, $records);

            if ($recordIds !== []) {
                $source = $card->make();

                $seenIds = $this->seenAmong($viewer, $type, $recordIds, $source);

                $cards = [...$cards, ...self::cardsOfType($type, $source->cardsOf($seenIds))];
            }
        }

        return $cards;
    }

    /**
     * Whether the record's card shows only in a chat that holds a mark of it; a record whose type has no card shows
     * anywhere.
     */
    public function showsOnlyWhereMarked(RecordReference $record): bool
    {
        return $this->factsOf($record)
            ->filter(static fn (CardOf $card): bool => $card->showsOnlyWhereMarked)
            ->isDefined();
    }

    /**
     * Whether a user can dock the record from its menu.
     */
    public function isOfferedForDock(RecordReference $record): bool
    {
        return $this->factsOf($record)
            ->filter(static fn (CardOf $card): bool => $card->isOfferedForDock)
            ->isDefined();
    }

    /**
     * The record types that have a card.
     *
     * @return list<string>
     */
    public function cardedTypes(): array
    {
        return array_keys($this->cards);
    }

    /**
     * The broadcasts after which a card of one of the records is read again: the events of its type, only as they happen
     * in a record the card shows.
     *
     * @param  list<RecordReference>  $records
     * @return list<string>
     */
    public function eventsOf(array $records): array
    {
        $events = [];

        foreach ($this->cards as $type => $card) {
            $ofType = self::ofType($type, $records);

            if ($ofType !== []) {
                $groups = $this->reloadSignals->signalsOf($card->name);

                array_push($events, ...DataResolver::broadcastNamesAt($groups, $card->make()->shownRecords($ofType)));
            }
        }

        return array_values(array_unique($events));
    }

    /**
     * The broadcasts after which what a page shows of one of the records is read again: those of its card, or the events
     * of its model for a type without a card.
     *
     * @param  list<RecordReference>  $records
     * @return list<string>
     */
    public function eventsOfEvery(array $records): array
    {
        $events = $this->eventsOf($records);

        foreach (array_diff_key($this->models, $this->cards) as $type => $model) {
            $ofType = self::ofType($type, $records);

            if ($ofType !== []) {
                $groups = $this->reloadSignals->signalsOf($model);

                array_push($events, ...DataResolver::broadcastNamesAt($groups, $ofType));
            }
        }

        return $events;
    }

    /**
     * What the card of the record's type says about itself; none for a type without a card.
     *
     * @param  RecordReference  $record
     * @return Option<CardOf>
     */
    private function factsOf(RecordReference $record): Option
    {
        return Option::fromArraysValue($this->cards, $record->type)
            ->map(static fn (JournalClass $card): CardOf => $card->attribute(CardOf::class));
    }

    /**
     * The cards by the text of their record's reference, each with its record's menu.
     *
     * @param  string  $type
     * @param  array<string, RecordCardData>  $cardsById
     * @return array<string, RecordCardData>
     */
    private static function cardsOfType(string $type, array $cardsById): array
    {
        $cards = [];

        foreach ($cardsById as $recordId => $card) {
            $reference = new RecordReference($type, $recordId);

            $cards[$reference->toText()] = $card->withContextMenu(RecordMenu::referenceTo($reference));
        }

        return $cards;
    }

    /**
     * The ids of the records of the type.
     *
     * @param  string  $type
     * @param  list<RecordReference>  $records
     * @return list<string>
     */
    private static function idsOfType(string $type, array $records): array
    {
        return array_column(self::ofType($type, $records), 'id');
    }

    /**
     * The records of the type.
     *
     * @param  string  $type
     * @param  list<RecordReference>  $records
     * @return list<RecordReference>
     */
    private static function ofType(string $type, array $records): array
    {
        return array_values(
            array_filter($records, static fn (RecordReference $record): bool => $record->type === $type),
        );
    }

    /**
     * The records the viewer sees.
     *
     * @param  Actor  $viewer
     * @param  string  $type
     * @param  list<string>  $recordIds
     * @param  RecordCard  $source
     * @return list<string>
     */
    private function seenAmong(Actor $viewer, string $type, array $recordIds, RecordCard $source): array
    {
        if ($this->permissions->readsEvery($viewer, $source->recordClass()->model)) {
            return $recordIds;
        }

        return $source->idsSeenBy($recordIds, $viewer);
    }
}
