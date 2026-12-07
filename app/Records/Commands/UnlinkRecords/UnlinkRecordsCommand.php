<?php

declare(strict_types=1);

namespace App\Records\Commands\UnlinkRecords;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Records\Policies\RecordLinkPolicy;
use App\Records\RecordCommand;
use App\Support\Data\RecordIdentity;

/**
 * Removes the link between two records in both directions and keeps both records; unlinking again changes nothing.
 *
 * @extends RecordCommand<null>
 */
#[HandledBy(UnlinkRecordsHandler::class)]
#[Authorize(RecordLinkPolicy::class, AccessType::Edit)]
final readonly class UnlinkRecordsCommand extends RecordCommand
{
    public function __construct(public RecordIdentity $source, public RecordIdentity $target) {}
}
