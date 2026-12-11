<?php

declare(strict_types=1);

namespace Domain\Documents\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\NumberAllocator;
use App\Engine\Domains\RequiredText;
use App\Engine\Domains\RootModel;
use App\Http\Data\ListPageItemData;
use App\Http\Data\RecordReaderData;
use App\Http\Enums\Icon;
use App\Http\Pages\Contracts\ListedRecord;
use App\Http\Pages\Contracts\ReadableRecord;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\Data\UpdateDocumentData;
use Domain\Documents\Enums\DocumentStatus;
use Domain\Documents\Events\DocumentCreated;
use Domain\Documents\Events\DocumentDeleted;
use Domain\Documents\Events\DocumentUpdated;
use Domain\Documents\Exceptions\DocumentRefused;
use Domain\Documents\Http\DocumentAction;
use Domain\Documents\Resources\DocumentResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Spatie\LaravelData\Optional;

/**
 * Lasting knowledge about the project, revised and referred to later. The root of the Documents domain.
 *
 * @property string $id
 * @property string $actor_id
 * @property int $number
 * @property string $title
 * @property string $abstract
 * @property string $body
 * @property DocumentStatus $status
 */
#[Table('documents')]
final class Document extends RootModel implements ListedRecord, ReadableRecord
{
    use MatchesWords;

    protected const string WORDS_COLUMN = 'title';

    private const int TITLE_MAX_LENGTH = 200;

    /**
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => DocumentStatus::Open->value,
    ];

    protected function casts(): array
    {
        return ['status' => DocumentStatus::class];
    }

    // ----------[ Constructors ]----------

    /**
     * A new document with the next document number.
     */
    public static function create(Actor $actor, CreateDocumentData $data): self
    {
        $label = trim($data->title);
        self::assertValidTitle($label);

        $document = new self();
        $document->actor_id = $actor->getKey();
        $document->number = NumberAllocator::of(self::class)->next();
        $document->title = $label;
        $document->abstract = $data->abstract;
        $document->body = $data->body;
        $document->save();
        $document->raise(new DocumentCreated($document->id, $document->number));

        return $document;
    }

    // ----------[ Mutations ]----------

    /**
     * Changes the document by the given values and raises its update event.
     */
    public function updateWith(UpdateDocumentData $data): void
    {
        if (! $data->title instanceof Optional) {
            $this->title = trim($data->title);
            self::assertValidTitle($this->title);
        }

        if (! $data->abstract instanceof Optional) {
            $this->abstract = $data->abstract;
        }

        if (! $data->body instanceof Optional) {
            $this->body = $data->body;
        }

        if (! $data->status instanceof Optional) {
            $this->assertMayMoveTo($data->status);
            $this->status = $data->status;
        }

        $this->save();
        $this->raise(new DocumentUpdated($this->id, $this->number));
    }

    public function delete(): bool
    {
        $deleted = (bool) parent::delete();
        $this->raise(new DocumentDeleted($this->id, $this->number));

        return $deleted;
    }

    // ----------[ Getters ]----------

    public function asResource(): DocumentResource
    {
        return DocumentResource::from($this);
    }

    /**
     * The document with its status, its abstract and its body.
     */
    public function toRecordReader(): RecordReaderData
    {
        $reader = RecordReaderData::titled($this->title)
            ->withMeta("Doc {$this->number}")
            ->withSubtitle($this->abstract)
            ->withState($this->status->label(), $this->status->tone())
            ->withMarkdownBody($this->body);
        $actions = DocumentAction::offeredFor($this->status);

        return array_reduce($actions, $this->withAction(...), $reader);
    }

    /**
     * A document as an item of the documents list, with its number, title and status.
     */
    public function toListItem(): ListPageItemData
    {
        $href = route('documents.show', $this->id);
        $line = "Doc {$this->number} · {$this->abstract}";

        return ListPageItemData::of($this->id, $this->title, Icon::Documents, $href)
            ->withLine($line);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a change of status when the document has ended.
     */
    private function assertMayMoveTo(DocumentStatus $status): void
    {
        $this->status->assertMayMoveTo($status, fn () => DocumentRefused::ended($this->number, $status->value));
    }

    /**
     * Refuses a title that is empty or too long.
     */
    private static function assertValidTitle(string $value): void
    {
        RequiredText::assertFits($value, self::TITLE_MAX_LENGTH, DocumentRefused::invalidTitle(...));
    }

    // ----------[ Internals ]----------

    // ----------[ Scopes ]----------

    /**
     * Orders the documents by number, newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestNumberFirst(Builder $query): void
    {
        $query->orderByDesc('number');
    }

    /**
     * The reader with one action of the document on it.
     */
    private function withAction(RecordReaderData $reader, DocumentAction $action): RecordReaderData
    {
        $resource = $this->asResource();

        return $action->addTo($reader, $resource);
    }
}
