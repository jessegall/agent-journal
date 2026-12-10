<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\CloseDocument;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use Domain\Documents\Data\CloseResult;
use Domain\Documents\DocumentCommand;
use Domain\Documents\Dtos\DraftTarget;
use Domain\Documents\Policies\DocumentPolicy;

/**
 * Closes the editor's draft: a new revision when its text changed, none when it did not. Closing the same draft
 * again returns the first outcome.
 *
 * @extends DocumentCommand<CloseResult>
 */
#[Authorize(DocumentPolicy::class, AccessType::Update)]
final readonly class CloseDocumentCommand extends DocumentCommand
{
    public function __construct(public DraftTarget $draft) {}

    /**
     * The number or id of the document the draft belongs to.
     */
    public function documentNumber(): string
    {
        return $this->draft->documentNumber;
    }
}
