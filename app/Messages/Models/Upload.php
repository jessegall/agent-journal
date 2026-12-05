<?php

declare(strict_types=1);

namespace App\Messages\Models;

use App\Actors\ActorReference;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Messages\Events\UploadAttached;
use App\Messages\Events\UploadStored;
use App\Messages\Resources\UploadResource;
use App\Records\Contracts\ReadableModel;
use App\Support\Eloquent\BelongsToOneActor;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A file a user attached to a message: it belongs to the actor who uploaded it, keeps its name, type and size, names its
 * stored file in the uploads place, and is carried by the message it was sent with.
 *
 * @property string $id
 * @property string $actor_type
 * @property string $actor_id
 * @property string|null $message_id
 * @property string $name
 * @property string $mime_type
 * @property int $size
 * @property string $stored_path
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 *
 * @mixin \Eloquent
 */
final class Upload extends JournalModel implements ReadableModel
{
    use BelongsToOneActor;
    use BoundedReads;
    use Linkable;

    protected function casts(): array
    {
        return [
            'size' => 'integer',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A file the actor uploaded, kept under the stored path, which no message carries yet.
     */
    public static function create(
        ActorReference $actor,
        string $name,
        string $mimeType,
        int $size,
        string $storedPath,
    ): self {
        $upload = new self();
        $upload->prepare($actor, $name, $mimeType, $size, $storedPath);
        $upload->saveAndAssert();
        $upload->raise(new UploadStored($upload->id));

        return $upload;
    }

    // ----------[ Mutations ]----------

    /**
     * The message the upload was sent with carries it from now on.
     */
    public function attachTo(string $messageId): void
    {
        $this->message_id = $messageId;
        $this->saveAndAssert();
        $this->raise(new UploadAttached($this->id, $messageId));
    }

    // ----------[ Transformers ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): UploadResource
    {
        return UploadResource::from($this);
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<Message, $this>
     */
    public function message(): BelongsTo
    {
        return $this->belongsTo(Message::class);
    }

    // ----------[ Internals ]----------

    private function prepare(ActorReference $actor, string $name, string $mimeType, int $size, string $storedPath): void
    {
        $this->belongTo($actor);
        $this->name = $name;
        $this->mime_type = $mimeType;
        $this->size = $size;
        $this->stored_path = $storedPath;
    }

    // ----------[ Queries ]----------

    /**
     * The acting actor's uploads no message carries yet, by id, locked for their message.
     *
     * @param  list<string>  $ids
     * @return list<self>
     */
    public static function findUnsentOfActor(array $ids): array
    {
        $uploads = self::query()->whereKey($ids)->unsent()->lockForUpdate()->get();

        return array_values($uploads->all());
    }

    /**
     * An upload of any actor a message carries, for a reader of that message's inbox to download.
     */
    public static function findSent(string $uploadId): self|null
    {
        return self::query()->acrossActors()->whereKey($uploadId)->sent()->with('message')->first();
    }

    // ----------[ Scopes ]----------

    /**
     * The uploads attached to messages selected by this query.
     *
     * @param  Builder<self>  $query
     * @param  Builder<Message>  $messages
     */
    #[Scope]
    protected function ofMessages(Builder $query, Builder $messages): void
    {
        $query->whereIn('message_id', (clone $messages)->select('id'));
    }

    /**
     * The uploads no message carries yet.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function unsent(Builder $query): void
    {
        $query->whereNull('message_id');
    }

    /**
     * The uploads a message carries.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function sent(Builder $query): void
    {
        $query->whereNotNull('message_id');
    }
}
