<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\WriteDraftText;

use App\Bus\Attributes\HandledBy;
use Domain\Documents\Data\DraftReference;
use Domain\Documents\DocumentCommand;
use Domain\Documents\Dtos\DraftTarget;
use Domain\Documents\Support\DraftText;

/**
 * Writes a whole draft text into an open draft as one edit; only an action that opened the draft runs it.
 *
 * @extends DocumentCommand<DraftReference>
 */
#[HandledBy(WriteDraftTextHandler::class)]
final readonly class WriteDraftTextCommand extends DocumentCommand
{
    public function __construct(public DraftTarget $target, public DraftText $text) {}

    /**
     * The number or id of the document the draft belongs to.
     */
    public function documentNumber(): string
    {
        return $this->target->documentNumber;
    }
}
