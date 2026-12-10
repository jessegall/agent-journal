<?php

declare(strict_types=1);

namespace Domain\Documents\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\Data\UpdateDocumentData;
use Domain\Documents\Enums\DocumentStatus;
use Domain\Documents\Events\DocumentCreated;
use Domain\Documents\Events\DocumentDeleted;
use Domain\Documents\Events\DocumentUpdated;
use Domain\Documents\Exceptions\DocumentRefused;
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
final class Document extends RootModel
{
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
        $document->number = self::nextNumber();
        $document->title = $label;
        $document->abstract = $data->abstract;
        $document->body = $data->body;
        $document->save();
        $document->raise(new DocumentCreated($document->id, $document->number));

        return $document;
    }

    // ----------[ Mutations ]----------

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

    // ----------[ Answers ]----------

    public function asResource(): DocumentResource
    {
        return new DocumentResource(
            $this->id,
            $this->actor_id,
            $this->number,
            $this->title,
            $this->abstract,
            $this->body,
            $this->status,
        );
    }

    // ----------[ Rules ]----------

    private function assertMayMoveTo(DocumentStatus $status): void
    {
        if ($this->status->isEnded() && $status !== $this->status) {
            throw DocumentRefused::ended($this->number, $status->value);
        }
    }

    private static function assertValidTitle(string $value): void
    {
        if ($value === '' || mb_strlen($value) > self::TITLE_MAX_LENGTH) {
            throw DocumentRefused::invalidTitle($value);
        }
    }

    // ----------[ Internals ]----------

    /**
     * The next value of the document sequence: journal-wide, never given twice, gaps allowed after a rollback.
     */
    private static function nextNumber(): int
    {
        $next = new self()->getConnection()->selectOne("select nextval('documents_number_seq') as number");

        return (int) $next->number;
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestNumberFirst(Builder $query): void
    {
        $query->orderByDesc('number');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function matching(Builder $query, string $words): void
    {
        $query->whereLike('title', '%'.$words.'%');
    }
}
