<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Domains\Contracts\DomainRegistry;
use App\Engine\Options\Option;
use App\Engine\Records\Contracts\ReloadSignalReader;
use App\Engine\Records\RecordReference;
use App\Http\Menus\RecordMenu;
use Domain\Chat\Contracts\RecordCard;
use Domain\Chat\Data\RecordCardData;
use Domain\Chat\Exceptions\RecordCardConflict;

/**
 * The card of every type of record a running domain gives one for, and the cards of the records themselves.
 */
final readonly class RecordCardRegistry
{
    /**
     * The cards by the type of their record.
     *
     * @var array<string, RecordCard>
     */
    private array $cards;

    public function __construct(DomainRegistry $domains, private ReloadSignalReader $reloadSignals)
    {
        $cards = [];

        foreach ($domains->extensionsOf(RecordCard::class) as $card) {
            $type = self::typeOf($card);

            foreach (Option::fromArraysValue($cards, $type) as $previous) {
                throw RecordCardConflict::twoCards($type, $previous::class, $card::class);
            }

            $cards[$type] = $card;
        }

        $this->cards = $cards;
    }

    /**
     * The card of the record's type; none for a type no domain gives one for.
     *
     * @param  RecordReference  $record
     * @return Option<RecordCard>
     */
    public function cardOf(RecordReference $record): Option
    {
        return Option::fromArraysValue($this->cards, $record->type);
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
                $cards = [...$cards, ...self::cardsOfType($type, $card->cardsOf($recordIds))];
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
        return $this->cardOf($record)
            ->filter(static fn (RecordCard $card): bool => $card::showsOnlyWhereMarked())
            ->isDefined();
    }

    /**
     * Whether a user can dock the record from its menu.
     */
    public function isOfferedForDock(RecordReference $record): bool
    {
        return $this->cardOf($record)
            ->filter(static fn (RecordCard $card): bool => $card::isOfferedForDock())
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
        return $this->reloadSignals->signalsOf(...array_map(get_class(...), array_values($this->cards)));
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

    /**
     * The type of the card's records, as a reference writes it.
     */
    private static function typeOf(RecordCard $card): string
    {
        $recordClass = $card::recordClass();

        return new $recordClass()->getMorphClass();
    }
}
