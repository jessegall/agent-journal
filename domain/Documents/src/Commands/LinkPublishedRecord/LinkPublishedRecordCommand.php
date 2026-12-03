<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\LinkPublishedRecord;

use App\Bus\Command;
use App\Support\Data\RecordIdentity;

/**
 * Links a document or report the publishing action just made to one record it is about; only that action runs it.
 *
 * @extends Command<null>
 */
final readonly class LinkPublishedRecordCommand extends Command
{
    public function __construct(public RecordIdentity $source, public RecordIdentity $target) {}
}
