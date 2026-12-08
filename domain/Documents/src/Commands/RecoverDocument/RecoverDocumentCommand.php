<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\RecoverDocument;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use Domain\Documents\Data\CloseResult;
use Domain\Documents\DocumentCommand;
use Domain\Documents\Dtos\DraftTarget;
use Domain\Documents\Models\Document;
use Domain\Documents\Policies\DocumentPolicy;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Required;

/**
 * A user closes an abandoned draft at the version they were shown, with a reason; a changed text becomes the next
 * revision under the draft's author.
 *
 * @extends DocumentCommand<CloseResult>
 */
#[HandledBy(RecoverDocumentHandler::class)]
#[Authorize(DocumentPolicy::class, AccessType::AdministerDocuments)]
final readonly class RecoverDocumentCommand extends DocumentCommand
{
    public function __construct(
        public DraftTarget $draft,
        #[Required, Max(Document::SETTLEMENT_REASON_CHARACTER_LIMIT)]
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
