<?php

declare(strict_types=1);

namespace App\Http\RecordCards;

use App\Engine\Records\RecordReference;
use App\Http\Data\RecordCardData;
use App\Http\Menus\RecordMenu;
use App\Http\Pages\Contracts\RecordCard;
use Illuminate\Contracts\Container\Container;
use Override;

/**
 * Reads the cards of records of any type, in one read for each type.
 */
final readonly class RecordCardReader implements Contracts\RecordCardReader
{
    public function __construct(private RecordCardRegistry $registry, private Container $container) {}

    /**
     * The cards of the records, by the text of their reference; a record that is gone or whose type has no card has none.
     *
     * @param  list<RecordReference>  $records
     * @return array<string, RecordCardData>
     */
    #[Override]
    public function cardsOf(array $records): array
    {
        $cards = [];

        foreach ($this->registry->all() as $recordClass => $class) {
            $type = new $recordClass()->getMorphClass();
            $recordIds = self::idsOfType($type, $records);

            $cards = [
                ...$cards,
                ...$this->cardsOfType($type, $class, $recordIds),
            ];
        }

        return $cards;
    }

    /**
     * Whether the record's card waits for you; a record whose type has no card does not.
     */
    #[Override]
    public function isWaiting(RecordReference $record): bool
    {
        foreach ($this->registry->all() as $recordClass => $class) {
            if ($record->isOf($recordClass)) {
                return $this->container->make($class)->isWaiting($record->id);
            }
        }

        return false;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function showsOnlyWhereMarked(RecordReference $record): bool
    {
        foreach ($this->registry->all() as $recordClass => $class) {
            if ($record->isOf($recordClass)) {
                return $class::showsOnlyWhereMarked();
            }
        }

        return false;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function cardedTypes(): array
    {
        return $this->registry->cardedTypes();
    }

    /**
     * The cards of the records of one type, by the text of their reference; none is read when there is no record.
     *
     * @param  string  $type
     * @param  class-string<RecordCard>  $class
     * @param  list<string>  $recordIds
     * @return array<string, RecordCardData>
     */
    private function cardsOfType(string $type, string $class, array $recordIds): array
    {
        if ($recordIds === []) {
            return [];
        }

        $cards = [];

        foreach ($this->container->make($class)->cardsOf($recordIds) as $recordId => $card) {
            $reference = new RecordReference($type, $recordId);

            $cards[$reference->toText()] = $card->withContextMenu(RecordMenu::markOfReference($reference));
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
        $recordIds = [];

        foreach ($records as $record) {
            $isOfType = $record->type === $type;

            if ($isOfType) {
                $recordIds[] = $record->id;
            }
        }

        return $recordIds;
    }
}
