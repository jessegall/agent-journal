<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Records\RecordReference;
use App\Mcp\Contracts\OverviewExtension;

/**
 * Reads what every enabled domain adds to the overview of a record.
 */
final readonly class OverviewFieldsReader
{
    public function __construct(private Journal $journal) {}

    /**
     * The fields of every domain, by their names.
     *
     * @param  RecordReference  $record
     * @return array<string, mixed>
     */
    public function fieldsOf(RecordReference $record): array
    {
        $fields = [];

        foreach ($this->journal->extensions()->implementing(OverviewExtension::class)->make() as $extension) {
            $fields = [...$fields, ...$extension->fieldsOf($record)];
        }

        return $fields;
    }
}
