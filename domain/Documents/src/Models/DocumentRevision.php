<?php

declare(strict_types=1);

namespace Domain\Documents\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ChildModel;
use App\Http\Data\ReaderLineData;
use Domain\Documents\Resources\DocumentRevisionResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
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
 * @property string $abstract
 * @property string $body
 * @property Carbon $created_at
 * @property-read Document $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('document_revisions')]
final class DocumentRevision extends ChildModel
{
    public const string|null UPDATED_AT = null;

    // ----------[ Constructors ]----------

    /**
     * The document's text as it is now, numbered one past its last revision. Made only by its document.
     */
    public static function create(Document $document, Actor $actor): self
    {
        $last = (int) $document->revisions()->max('number');

        $revision = new self();
        $revision->document_id = $document->id;
        $revision->number = $last + 1;
        $revision->actor_id = $actor->getKey();
        $revision->title = $document->title;
        $revision->abstract = $document->abstract;
        $revision->body = $document->body;
        $revision->save();

        return $revision;
    }

    // ----------[ Getters ]----------

    #[Override]
    public function asResource(): DocumentRevisionResource
    {
        return DocumentRevisionResource::from($this);
    }

    /**
     * The revision as a line of its document's history.
     */
    public function toReaderLine(): ReaderLineData
    {
        $note = $this->created_at->toDayDateTimeString();

        return ReaderLineData::from(['text' => "Revision {$this->number}", 'note' => $note]);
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

    // ----------[ Scopes ]----------

    /**
     * Orders the revisions by number, newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestNumberFirst(Builder $query): void
    {
        $query->orderByDesc('number');
    }
}
