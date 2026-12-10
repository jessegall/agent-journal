<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Commands\LinkRecords;

use App\Deprecated\Records\Dtos\RecordPair;
use App\Deprecated\Records\RecordCommand;

/**
 * Links a record the actor may change, or one the same action just made, to one they may read; linking again changes
 * nothing.
 *
 * @extends RecordCommand<null>
 *
 * @deprecated
 */
final readonly class LinkRecordsCommand extends RecordCommand
{
    public function __construct(public RecordPair $records) {}
}
