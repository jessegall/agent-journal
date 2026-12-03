<?php

declare(strict_types=1);

namespace App\Messages\Models;

use App\Actors\ActorReference;
use App\Messages\Events\UploadAttached;
use App\Messages\Events\UploadStored;
use App\Messages\Resources\UploadResource;
use App\Support\Eloquent\BelongsToOneActor;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A file a user attached in the chat: it belongs to the actor who uploaded it, keeps its name, type and size, names its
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
final class Upload extends JournalModel
{
    use BelongsToOneActor;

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
        $upload->belongTo($actor);
        $upload->name = $name;
        $upload->mime_type = $mimeType;
        $upload->size = $size;
        $upload->stored_path = $storedPath;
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

    // ----------[ Queries ]----------

    /**
     * The acting actor's uploads no message carries yet, by id, locked for their message.
     *
     * @param  list<string>  $uploadIds
     * @return list<self>
     */
    public static function findUnsentOfActor(array $uploadIds): array
    {
        return array_values(self::query()
            ->whereKey($uploadIds)
            ->whereNull('message_id')
            ->lockForUpdate()
            ->get()
            ->all());
    }

    /**
     * An upload of any actor a message carries, for a reader of that message's inbox to download.
     */
    public static function findSent(string $uploadId): self|null
    {
        return self::query()->acrossActors()->whereKey($uploadId)->whereNotNull('message_id')->with('message')->first();
    }
}
