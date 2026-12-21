<?php

declare(strict_types=1);

namespace Domain\Documents\Data;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Enums\Icon;
use App\Http\Data\PageComponentData;
use App\Http\Data\ReaderStateData;
use App\Http\Support\SafeMarkdown;
use Domain\Chat\ChatDomain;
use Domain\Chat\Data\RecordCardData;
use Domain\Chat\Data\RecordCardValueData;
use Domain\Chat\Enums\RecordCardStatus;
use Domain\Documents\Models\Document;
use Illuminate\Support\Str;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The card of a document: its number, title and the number of its newest revision, with its first lines under it.
 */
#[TypeScript]
#[RequiresOptionalDomain(ChatDomain::class)]
final class DocumentCardData extends RecordCardData
{
    /**
     * The component that draws the first lines under the title, by its path from the domain's resources/js folder.
     */
    private const string BODY = 'exports/DocumentCardBody';

    /**
     * How many characters the first lines hold.
     */
    private const int START_LENGTH = 280;

    public function __construct(
        string $label,
        string $title,
        ReaderStateData $badge,
        RecordCardStatus $status,
        string $href,
        public readonly string $start,
    ) {
        $body = PageComponentData::ofPage(self::class, self::BODY);

        parent::__construct($label, $title, Icon::Documents, $badge, $status, $href, $body);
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

        $card = new self(
            __('documents.card.from_document.label', ['number' => $document->number]),
            $document->title,
            $badge,
            $status,
            route('documents.show', $document->id),
            self::startOf($document),
        );

        return $card->withValue(RecordCardValueData::text($badgeLabel));
    }

    /**
     * What the document is about as plain text: its abstract, else the first lines of its text.
     */
    private static function startOf(Document $document): string
    {
        $text = $document->abstract->orElse($document->body)->getOrElse('');

        return Str::limit(SafeMarkdown::plainTextOf($text), self::START_LENGTH);
    }
}
