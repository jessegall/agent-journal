<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\SaveDocumentDraft;

use Domain\Documents\Data\DraftReference;
use Domain\Documents\DocumentCommand;
use Domain\Documents\Dtos\DraftTarget;

/**
 * The editor saves a draft's title, abstract and body together, as one action.
 *
 * @extends DocumentCommand<DraftReference>
 *
 * @deprecated
 */
final readonly class SaveDocumentDraftCommand extends DocumentCommand
{
    public function __construct(
        public DraftTarget $draft,
        public string $title,
        public string $abstract,
        public string $body,
    ) {}
}
