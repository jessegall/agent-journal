<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\LinkPublishedRecord;

use App\Records\Contracts\RecordLinker;
use Domain\Documents\Commands\Support\DocumentCommandHandler;

/**
 * Links the published record to the target the publisher may read, inside the publishing transaction.
 */
final readonly class LinkPublishedRecordHandler extends DocumentCommandHandler
{
    public function __construct(private RecordLinker $links) {}

    public function handle(LinkPublishedRecordCommand $command): void
    {
        $this->links->linkPublished($command->source, $command->target);
    }
}
