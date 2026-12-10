<?php

declare(strict_types=1);

namespace App\Records\Commands\UnlinkRecords;

use App\Records\Dtos\RecordPair;
use App\Records\RecordCommand;

/**
 * Removes the link between two records in both directions and keeps both records; unlinking again changes nothing.
 *
 * @extends RecordCommand<null>
 *
 * @deprecated
 */
final readonly class UnlinkRecordsCommand extends RecordCommand
{
    public function __construct(public RecordPair $records) {}
}
