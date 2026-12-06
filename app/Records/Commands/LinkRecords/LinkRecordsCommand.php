<?php

declare(strict_types=1);

namespace App\Records\Commands\LinkRecords;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Records\Policies\RecordLinkPolicy;
use App\Records\RecordCommand;
use App\Support\Data\RecordIdentity;

/**
 * Links a record the actor may change, or one the same action just made, to one they may read; linking again changes
 * nothing.
 *
 * @extends RecordCommand<null>
 */
#[Authorize(RecordLinkPolicy::class, AccessType::Create)]
final readonly class LinkRecordsCommand extends RecordCommand
{
    public function __construct(public RecordIdentity $source, public RecordIdentity $target) {}
}
