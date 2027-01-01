<?php

declare(strict_types=1);

namespace Domain\Documents\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Domains\Exceptions\RelationNotSelected;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ActionNotice;
use App\Http\Pages\Contracts\CreatedAddress;
use App\Http\Pages\Contracts\CreatedNotice;
use App\Http\Support\RecordNumberWriter;
use Domain\Documents\Contracts\DocumentContract;
use Domain\Documents\Data\DocumentReaderData;
use Domain\Documents\Enums\DocumentStatus;
use Domain\Documents\Enums\DocumentType;
use Domain\Documents\Models\Document;
use Domain\Documents\Models\DocumentRevision;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Override;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A document as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class DocumentResource extends JournalResource implements ActionNotice, CreatedAddress, CreatedNotice, DocumentContract
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  Option<string>  $drafterId
     * @param  Option<string>  $reportMessageId
     * @param  int  $number
     * @param  string  $title
     * @param  Option<string>  $abstract
     * @param  Option<string>  $body
     * @param  DocumentStatus  $status
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  int  $textVersion
     * @param  DocumentType  $type
     * @param  Option<Collection<int, DocumentRevisionResource>>  $revisions
     * @param  Option<bool>  $isTextRead
     */
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly Option $drafterId,
        public readonly Option $reportMessageId,
        public readonly int $number,
        public readonly string $title,
        public readonly Option $abstract,
        public readonly Option $body,
        public readonly DocumentStatus $status,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly int $textVersion,
        public readonly DocumentType $type,
        #[RelatedResourceOf(DocumentRevision::class)]
        public readonly Option $revisions,
        public readonly Option $isTextRead,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function address(): string
    {
        return $this->createdAddress();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reference(): RecordReference
    {
        return RecordReference::to(Document::class, $this->id);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reading(RecordNumberWriter $numbers): RecordReaderData
    {
        $this->isTextRead->getOrThrow(RelationNotSelected::named('text'));

        $reader = DocumentReaderData::ofWords($this->number, $this->title, $this->abstract, $this->body);

        return $reader->withNamedRecords($numbers, $this->reference());
    }

    /**
     * The notice that says the document is saved.
     */
    #[Override]
    public function actionNotice(): string
    {
        return __('documents.resource.action_notice', ['number' => $this->number]);
    }

    /**
     * The document's page.
     */
    #[Override]
    public function createdAddress(): string
    {
        return route('documents.show', $this->id);
    }

    /**
     * What the user reads once the document is created.
     */
    #[Override]
    public function createdNotice(): string
    {
        return __('documents.resource.created_notice');
    }
}
