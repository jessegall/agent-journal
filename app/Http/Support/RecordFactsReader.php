<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\DomainModel;
use App\Http\Data\ListFactsData;
use App\Http\Pages\Contracts\RecordFactsSource;
use Illuminate\Container\Attributes\Scoped;

/**
 * The facts the enabled domains give records of one class, with their badges.
 */
#[Scoped]
final readonly class RecordFactsReader
{
    public function __construct(private Journal $journal, private RecordBadgeReader $badges) {}

    /**
     * The events after which the facts of records of the class may differ, beside those of the records themselves.
     *
     * @param  class-string<DomainModel>  $recordClass
     * @return list<class-string>
     */
    public function reloadSignals(string $recordClass): array
    {
        return $this->badges->reloadSignals($recordClass);
    }

    /**
     * The facts of the records, by their ids; a record without any is left out.
     *
     * @param  class-string<DomainModel>  $recordClass
     * @param  list<string>  $recordIds
     * @return array<string, ListFactsData>
     */
    public function factsOf(string $recordClass, array $recordIds): array
    {
        $type = new $recordClass()->getMorphClass();
        $badges = $this->badges->badgesOf($recordClass, $recordIds);
        $facts = [];

        foreach ($this->journal->extensions()->implementing(RecordFactsSource::class)->make() as $source) {
            foreach ($source->factsOf($type, $recordIds) as $id => $given) {
                $facts[$id] = $given->withBadges($badges[$id]);
            }
        }

        return $facts;
    }
}
