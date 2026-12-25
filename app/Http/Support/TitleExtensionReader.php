<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Records\RecordReference;
use App\Http\Data\ReaderTitleExtensionData;
use App\Http\Pages\Contracts\TitleExtension;

/**
 * Reads what the enabled domains add to the line under the title of a record.
 */
final readonly class TitleExtensionReader
{
    public function __construct(private Journal $journal) {}

    /**
     * What the domains add for the record, in the order the domains are enabled.
     *
     * @param  RecordReference  $record
     * @return list<ReaderTitleExtensionData>
     */
    public function extensionsFor(RecordReference $record): array
    {
        $extensions = [];

        foreach ($this->extensions() as $extension) {
            foreach ($extension->extensionFor($record) as $shown) {
                $extensions[] = $shown;
            }
        }

        return $extensions;
    }

    /**
     * The event groups that change what stands under the title of the record.
     *
     * @param  RecordReference  $record
     * @return list<class-string<BusMessage>>
     */
    public function reloadSignals(RecordReference $record): array
    {
        $groups = [];

        foreach ($this->extensions() as $extension) {
            array_push($groups, ...$extension->reloadSignals($record));
        }

        return array_values(array_unique($groups));
    }

    /**
     * What the enabled domains add under titles.
     *
     * @return list<TitleExtension>
     */
    private function extensions(): array
    {
        return $this->journal->extensions()->implementing(TitleExtension::class)->make();
    }
}
