<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\EditDocument;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use Domain\Documents\Data\DraftReference;
use Domain\Documents\DocumentCommand;
use Domain\Documents\Dtos\BodyReplacement;
use Domain\Documents\Dtos\DetailsChange;
use Domain\Documents\Dtos\DraftTarget;
use Domain\Documents\Dtos\SectionEdit;
use Domain\Documents\Dtos\TextReplacement;
use Domain\Documents\Policies\DocumentPolicy;

/**
 * Makes one edit in an open draft at the version the editor holds: a section, the whole body, an exact piece of the
 * body, or the title and abstract.
 *
 * @extends DocumentCommand<DraftReference>
 */
#[HandledBy(EditDocumentHandler::class)]
#[Authorize(DocumentPolicy::class, AccessType::Edit)]
final readonly class EditDocumentCommand extends DocumentCommand
{
    public function __construct(
        public DraftTarget $draft,
        public SectionEdit|BodyReplacement|TextReplacement|DetailsChange $change,
    ) {}

    /**
     * The number or id of the document the draft belongs to.
     */
    public function documentNumber(): string
    {
        return $this->draft->documentNumber;
    }
}
