<?php

declare(strict_types=1);

namespace App\Http\RecordCards;

use App\Engine\Domains\RootModel;
use App\Http\Data\RecordCardData;
use App\Http\Pages\Contracts\RecordCard;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Override;

/**
 * A card made from the record's own model: its records are read in one query and each becomes its card data.
 */
abstract readonly class ModelRecordCard implements RecordCard
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function cardsOf(array $recordIds): array
    {
        $dataClass = $this->cardDataClass();
        $cards = [];

        foreach ($this->recordsOf($recordIds) as $record) {
            $cards[$record->getKey()] = $dataClass::from($record);
        }

        return $cards;
    }

    /**
     * The records with these ids, with what their cards show.
     *
     * @param  list<string>  $recordIds
     * @return Collection<int, covariant RootModel>
     */
    protected function recordsOf(array $recordIds): Collection
    {
        return $this->query()->findMany($recordIds);
    }

    /**
     * The card data a record becomes.
     *
     * @return class-string<RecordCardData>
     */
    abstract protected function cardDataClass(): string;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function showsOnlyWhereMarked(): bool
    {
        return false;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isWaiting(string $recordId): bool
    {
        return false;
    }

    /**
     * The query the records are read from, with what their cards show loaded.
     *
     * @return Builder<covariant RootModel>
     */
    protected function query(): Builder
    {
        return static::recordClass()::query();
    }
}
