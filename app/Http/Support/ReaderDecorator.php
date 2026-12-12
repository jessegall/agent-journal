<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Domains\RootModel;
use App\Engine\Records\RecordReference;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ReaderAddition;
use App\Http\Pages\Contracts\ReaderAdditionProvider;
use Illuminate\Contracts\Container\Container;

/**
 * Adds to a record's reader what every enabled domain adds to all readers.
 */
final readonly class ReaderDecorator
{
    public function __construct(private DomainRegistry $domains, private Container $container) {}

    /**
     * The record's reader with every domain's part added, in the order the domains are enabled.
     */
    public function applyTo(RecordReaderData $reader, RootModel $record): RecordReaderData
    {
        $reference = RecordReference::of($record);
        $added = $reader;

        foreach ($this->additions() as $addition) {
            $added = $addition->addTo($added, $reference);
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

        foreach ($this->domains->domains() as $domain) {
            $made = $this->additionsOf($domain);
            array_push($additions, ...$made);
        }

        return $additions;
    }

    /**
     * The parts one domain adds to readers; none for a domain that adds nothing.
     *
     * @return list<ReaderAddition>
     */
    private function additionsOf(Domain $domain): array
    {
        if (! $domain instanceof ReaderAdditionProvider) {
            return [];
        }

        $classes = $domain->readerAdditions();

        return array_map($this->container->make(...), $classes);
    }
}
