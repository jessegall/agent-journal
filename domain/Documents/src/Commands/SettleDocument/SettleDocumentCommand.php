<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\SettleDocument;

use Domain\Documents\DocumentCommand;

/**
 * Settles a document at the revision the settler read, with the reason it needs no more attention.
 *
 * @extends DocumentCommand<null>
 *
 * @deprecated
 */
final readonly class SettleDocumentCommand extends DocumentCommand
{
    public function __construct(
        public int $documentNumber,
        public int $expectedRevision,
        public string $reason,
    ) {}
}
