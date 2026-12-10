<?php

declare(strict_types=1);

namespace Domain\Inboxes\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ChildModel;
use Domain\Inboxes\Data\CreateUploadData;
use Domain\Inboxes\Events\UploadCreated;
use Domain\Inboxes\Resources\UploadResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * A file stored in an inbox, given to a message when the message is written.
 *
 * @property string $id
 * @property string $inbox_id
 * @property string|null $message_id
 * @property string $actor_key
 * @property string $name
 * @property string $mime_type
 * @property int $size
 * @property string $stored_path
 */
#[Table('uploads')]
final class Upload extends ChildModel
{
    public const string|null UPDATED_AT = null;

    /**
     * The folder of the local disk uploads are stored in.
     */
    private const string FOLDER = 'uploads';

    /**
     * A file a member stores in the inbox before writing the message it belongs to.
     */
    public static function create(Inbox $inbox, Actor $actor, CreateUploadData $data): self
    {
        $inbox->assertMember($actor);

        $file = $data->file;
        $upload = new self();
        $upload->inbox_id = $inbox->id;
        $upload->actor_key = $actor->getKey();
        $upload->name = $file->getClientOriginalName();
        $upload->mime_type = (string) $file->getMimeType();
        $upload->size = (int) $file->getSize();
        $upload->stored_path = (string) Storage::disk('local')->putFile(self::FOLDER, $file);
        $upload->save();
        $upload->raise(new UploadCreated($inbox->id, $upload->id));

        return $upload;
    }

    /**
     * Gives the upload to the message it was stored for; called only by Message::create.
     */
    public function giveTo(Message $message): void
    {
        $this->message_id = $message->id;
        $this->save();
    }

    public function asResource(): UploadResource
    {
        return new UploadResource(
            $this->id,
            $this->inbox_id,
            $this->message_id,
            $this->actor_key,
            $this->name,
            $this->mime_type,
            $this->size,
        );
    }

    /**
     * @return BelongsTo<Inbox, $this>
     */
    public function root(): BelongsTo
    {
        return $this->belongsTo(Inbox::class, 'inbox_id');
    }

    /**
     * @param  Builder<self>  $query
     * @param  list<string>  $ids
     */
    #[Scope]
    protected function withIds(Builder $query, array $ids): void
    {
        $query->whereKey($ids);
    }
}
