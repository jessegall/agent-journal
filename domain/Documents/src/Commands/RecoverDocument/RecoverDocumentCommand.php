<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\RecoverDocument;

use Domain\Documents\Data\CloseResult;
use Domain\Documents\DocumentCommand;
use Domain\Documents\Dtos\DraftTarget;

/**
 * A user closes an abandoned draft at the version they were shown, with a reason; a changed text becomes the next
 * revision under the draft's author.
 *
 * @extends DocumentCommand<CloseResult>
 *
 * @deprecated
 */
final readonly class RecoverDocumentCommand extends DocumentCommand
{
    public function __construct(
        public DraftTarget $draft,
        public string $reason,
    ) {}

    /**
     * The number or id of the document the draft belongs to.
     */
    public function documentNumber(): string
    {
        return $this->draft->documentNumber;
    }
}
