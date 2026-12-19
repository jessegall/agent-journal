<?php

declare(strict_types=1);

namespace Domain\Documents\Data;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Enums\Icon;
use App\Http\Data\ReaderStateData;
use Domain\Chat\ChatDomain;
use Domain\Chat\Data\RecordCardData;
use Domain\Chat\Enums\RecordCardStatus;
use Domain\Documents\Models\Document;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The card of a document: its number, title and the number of its newest revision.
 */
#[TypeScript]
#[RequiresOptionalDomain(ChatDomain::class)]
final class DocumentCardData extends RecordCardData
{
    public function __construct(
        string $label,
        string $title,
        ReaderStateData $badge,
        RecordCardStatus $status,
        string $href,
    ) {
        parent::__construct($label, $title, Icon::Documents, $badge, $status, $href);
    }

    /**
     * The card of the document, read with its revision count.
     */
    public static function fromDocument(Document $document): self
    {
        $badgeLabel = __('documents.card.from_document.revision', ['number' => (int) $document->revisions_count]);

        $badge = ReaderStateData::from([
            'label' => $badgeLabel,
            'tone' => $document->status->tone(),
        ]);

        $status = $document->status->isEnded() ? RecordCardStatus::Ended : RecordCardStatus::Open;

        return new self(
            __('documents.card.from_document.label', ['number' => $document->number]),
            $document->title,
            $badge,
            $status,
            route('documents.show', $document->id),
        );
    }
}
