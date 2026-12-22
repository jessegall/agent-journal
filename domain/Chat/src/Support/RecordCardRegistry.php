<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\JournalClass;
use App\Engine\Options\Option;
use App\Engine\Records\Contracts\ReloadSignalReader;
use App\Engine\Records\RecordReference;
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

    public function __construct(Journal $journal, private ReloadSignalReader $reloadSignals)
    {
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
            $recordIds = self::idsOfType($type, $records);

            if ($recordIds !== []) {
                $cards = [...$cards, ...self::cardsOfType($type, $card->make()->cardsOf($recordIds))];
            }
        }

        return $cards;
    }

    /**
     * Whether the record waits for the user; a record whose type has no card does not.
     */
    public function isWaiting(RecordReference $record): bool
    {
        return $this->cardOf($record)
            ->filter(static fn (RecordCard $card): bool => $card->isWaiting($record->id))
            ->isDefined();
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
     * The event groups after which a card is read again.
     *
     * @return list<class-string>
     */
    public function eventGroups(): array
    {
        return $this->reloadSignals->signalsOf(...array_column($this->cards, 'name'));
    }

    /**
     * The event groups after which a card of one of the records is read again: only those of the records' types.
     *
     * @param  list<RecordReference>  $records
     * @return list<class-string>
     */
    public function eventGroupsOf(array $records): array
    {
        $types = array_unique(array_map(static fn (RecordReference $record): string => $record->type, $records));
        $cards = array_intersect_key($this->cards, array_flip($types));

        return $cards === [] ? [] : $this->reloadSignals->signalsOf(...array_column($cards, 'name'));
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
        $ofType = array_filter($records, static fn (RecordReference $record): bool => $record->type === $type);

        return array_column($ofType, 'id');
    }
}
