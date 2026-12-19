<?php

declare(strict_types=1);

namespace Domain\Documents\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Attributes\SequenceNumber;
use App\Engine\Domains\ChildModel;
use App\Engine\Domains\Concerns\MatchesNumber;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\Option;
use App\Http\Data\ReaderLineData;
use Domain\Documents\Models\Concerns\Api\DocumentRevisionRelationApi;
use Domain\Documents\Resources\DocumentRevisionResource;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * One saved text of a document: its title, abstract and body as they were saved, and who saved them.
 *
 * @property string $id
 * @property string $document_id
 * @property int $number
 * @property string $actor_id
 * @property string $title
 * @property-read ClearableOption<string> $abstract
 * @property-write string|Option<string> $abstract
 * @property-read ClearableOption<string> $body
 * @property-write string|Option<string> $body
 * @property Carbon $created_at
 * @property-read Document $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> withNumber(int $number)
 *
 * @mixin \Eloquent
 */
#[SequenceNumber('number')]
#[Table('document_revisions')]
final class DocumentRevision extends ChildModel
{
    use BelongsToOneActor;
    use DocumentRevisionRelationApi;
    use MatchesNumber;

    /**
     * The updated at.
     */
    public const string|null UPDATED_AT = null;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'abstract' => ClearableOption::class,
            'body' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The document's text as it is now, numbered one past its last revision. Made only by its document.
     */
    public static function create(Document $document, Actor $actor): self
    {
        $revision = new self();

        $revision->setActor($actor);

        $revision->setDocument($document);

        $revision->title = $document->title;
        $revision->abstract = $document->abstract;
        $revision->body = $document->body;

        $revision->save();

        return $revision;
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<Document, $this>
     */
    #[Override]
    public function root(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'document_id');
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): DocumentRevisionResource
    {
        return DocumentRevisionResource::from($this);
    }

    /**
     * The revision as a line of its document's history, which opens the revision's own text.
     */
    public function toReaderLine(): ReaderLineData
    {
        $note = $this->created_at->isoFormat(__('documents.revision.to_reader_line.time_format'));

        $text = __('documents.revision.to_reader_line.text', ['number' => $this->number]);

        $href = route('documents.revision', [
            'document' => $this->document_id,
            'revision' => $this->number,
        ]);

        return ReaderLineData::linkingTo($text, $note, $href);
    }
}
