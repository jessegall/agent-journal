<?php

declare(strict_types=1);

namespace App\Mcp\Contracts;

use App\Engine\Records\RecordReference;

/**
 * What one domain adds to the overview an agent reads of any record, such as the comments on it.
 */
interface OverviewExtension
{
    /**
     * The domain's fields by their names; none when it has nothing to say about the record.
     *
     * @param  RecordReference  $record
     * @return array<string, mixed>
     */
    public function fieldsOf(RecordReference $record): array;
}
