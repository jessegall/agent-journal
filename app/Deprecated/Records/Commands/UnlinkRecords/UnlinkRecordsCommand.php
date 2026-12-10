<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Commands\UnlinkRecords;

use App\Deprecated\Records\Dtos\RecordPair;
use App\Deprecated\Records\RecordCommand;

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
