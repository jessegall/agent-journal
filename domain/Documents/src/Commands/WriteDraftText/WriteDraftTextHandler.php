<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\WriteDraftText;

use Domain\Documents\Commands\Support\DocumentCommandHandler;
use Domain\Documents\Data\DraftReference;
use Domain\Documents\Support\DraftEditor;

/**
 * Saves the text as the draft's next version under the draft's holder and version checks.
 */
final readonly class WriteDraftTextHandler extends DocumentCommandHandler
{
    public function __construct(private DraftEditor $edits) {}

    public function handle(WriteDraftTextCommand $command): DraftReference
    {
        return $this->edits->saveEdit($command->target, fn () => $command->text);
    }
}
