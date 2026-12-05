<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\CloseDocument;

use Domain\Documents\Commands\Support\DocumentCommandHandler;
use Domain\Documents\Data\CloseResult;
use Domain\Documents\Support\DraftCloser;

final readonly class CloseDocumentHandler extends DocumentCommandHandler
{
    public function __construct(private DraftCloser $drafts) {}

    public function handle(CloseDocumentCommand $command): CloseResult
    {
        return $this->drafts->closeOwned($command->draft);
    }
}
