<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\DomainModel;
use App\Http\Data\ListBadgeData;
use App\Http\Pages\Contracts\RecordBadgeSource;
use Illuminate\Container\Attributes\Scoped;

/**
 * The badges the enabled domains give records of one class.
 */
#[Scoped]
final readonly class RecordBadgeReader
{
    public function __construct(private Journal $journal) {}

    /**
     * The badges of the records, by their ids; a record without any has an empty list.
     *
     * @param  class-string<DomainModel>  $recordClass
     * @param  list<string>  $recordIds
     * @return array<string, list<ListBadgeData>>
     */
    public function badgesOf(string $recordClass, array $recordIds): array
    {
        $type = self::typeOf($recordClass);
        $badges = array_fill_keys($recordIds, []);

        foreach ($this->sources() as $source) {
            foreach ($source->badgesOf($type, $recordIds) as $id => $given) {
                $badges[$id] = [...$badges[$id], ...$given];
            }
        }

        return $badges;
    }

    /**
     * The events after which the badges of records of the class may differ.
     *
     * @param  class-string<DomainModel>  $recordClass
     * @return list<class-string>
     */
    public function reloadSignals(string $recordClass): array
    {
        $type = self::typeOf($recordClass);
        $signals = [];

        foreach ($this->sources() as $source) {
            array_push($signals, ...$source->reloadSignals($type));
        }

        return $signals;
    }

    /**
     * The record type of the class.
     *
     * @param  class-string<DomainModel>  $recordClass
     * @return string
     */
    private static function typeOf(string $recordClass): string
    {
        return new $recordClass()->getMorphClass();
    }

    /**
     * Every source of badges of the enabled domains.
     *
     * @return list<RecordBadgeSource>
     */
    private function sources(): array
    {
        return $this->journal->extensions()->implementing(RecordBadgeSource::class)->make();
    }
}
