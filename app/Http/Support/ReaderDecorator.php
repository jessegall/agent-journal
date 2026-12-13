<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Domains\DomainRegistry;
use App\Engine\Domains\RootModel;
use App\Engine\Records\RecordReference;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ActionableRecord;
use App\Http\Pages\Contracts\ReaderAddition;
use App\Http\Pages\Contracts\ReaderAdditionProvider;
use Illuminate\Contracts\Container\Container;

/**
 * Adds to a record's reader what every enabled domain adds to all readers, and the actions the record offers.
 */
final readonly class ReaderDecorator
{
    public function __construct(private DomainRegistry $domains, private Container $container) {}

    /**
     * The record's reader with every domain's part, in the order the domains are enabled, then the record's own actions.
     */
    public function applyTo(RecordReaderData $reader, RootModel $record): RecordReaderData
    {
        $reference = RecordReference::of($record);
        $added = $reader;

        foreach ($this->additions() as $addition) {
            $added = $addition->addTo($added, $reference);
        }

        if ($record instanceof ActionableRecord) {
            return $added->withActions($record->recordActions());
        }

        return $added;
    }

    /**
     * Every part the enabled domains add to readers.
     *
     * @return list<ReaderAddition>
     */
    private function additions(): array
    {
        $additions = [];

        foreach ($this->domains->providing(ReaderAdditionProvider::class) as $domain) {
            $classes = $domain->readerAdditions();
            $made = array_map($this->container->make(...), $classes);

            array_push($additions, ...$made);
        }

        return $additions;
    }
}
