<?php

declare(strict_types=1);

namespace Domain\Inboxes\Models;

use App\Casts\OptionCast;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ChildModel;
use Domain\Inboxes\Data\CreateUploadData;
use Domain\Inboxes\Events\UploadAttached;
use Domain\Inboxes\Events\UploadCreated;
use Domain\Inboxes\Resources\UploadResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * A file stored in an inbox, given to a message when the message is written.
 *
 * @property string $id
 * @property string $inbox_id
 * @property Option<string> $message_id
 * @property string $actor_id
 * @property string $name
 * @property string $mime_type
 * @property int $size
 * @property string $stored_path
 * @property Carbon $created_at
 * @property-read Inbox $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> withIds(list<string> $ids)
 *
 * @mixin \Eloquent
 */
#[Table('uploads')]
final class Upload extends ChildModel
{
    /**
     * The start of the MIME type of a file that is text.
     */
    private const string TEXT_MIME_PREFIX = 'text/';

    /**
     * The MIME types of files that are text though their type does not say so.
     */
    private const array TEXT_MIME_TYPES = [
        'application/json',
        'application/xml',
        'application/x-yaml',
    ];

    /**
     * The most bytes of a text file read whole.
     */
    private const int READABLE_SIZE_LIMIT = 100_000;

    public const string|null UPDATED_AT = null;

    /**
     * The folder of the local disk uploads are stored in.
     */
    private const string FOLDER = 'uploads';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['message_id' => OptionCast::class];
    }

    // ----------[ Constructors ]----------

    /**
     * A file a member stores in the inbox before writing the message it belongs to.
     */
    public static function create(Inbox $inbox, Actor $actor, CreateUploadData $data): self
    {
        $inbox->assertMember($actor);

        $file = $data->file;
        $upload = new self();
        $upload->inbox_id = $inbox->id;
        $upload->actor_id = $actor->getKey();
        $upload->name = $file->getClientOriginalName();
        $upload->mime_type = (string) $file->getMimeType();
        $upload->size = (int) $file->getSize();
        $upload->stored_path = (string) Storage::disk('local')->putFile(self::FOLDER, $file);
        $upload->save();
        $upload->raise(new UploadCreated($inbox->id, $upload->id));

        return $upload;
    }

    // ----------[ Mutations ]----------

    /**
     * Attaches the upload to the message it was stored for; only Message::create calls it.
     */
    public function attachTo(Message $message): void
    {
        $this->message_id = new Some($message->id);
        $this->save();
        $this->raise(new UploadAttached($this->inbox_id, $this->id, $message->id));
    }

    // ----------[ Getters ]----------

    /**
     * The file's text, for a text file small enough to read whole; none for any other file.
     *
     * @return Option<string>
     */
    public function readableText(): Option
    {
        $hasTextType = str_starts_with($this->mime_type, self::TEXT_MIME_PREFIX);
        $isText = $hasTextType || in_array($this->mime_type, self::TEXT_MIME_TYPES, true);
        $isSmall = $this->size <= self::READABLE_SIZE_LIMIT;
        $isReadable = $isText && $isSmall;

        if (! $isReadable) {
            return None::create();
        }

        return Option::fromValue(Storage::disk('local')->get($this->stored_path));
    }

    /**
     * The stored file as a download under its own name.
     */
    public function download(): StreamedResponse
    {
        return Storage::disk('local')->download($this->stored_path, $this->name);
    }

    public function asResource(): UploadResource
    {
        return UploadResource::from($this);
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<Inbox, $this>
     */
    public function root(): BelongsTo
    {
        return $this->belongsTo(Inbox::class, 'inbox_id');
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the query to the uploads with the ids.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $ids
     */
    #[Scope]
    protected function withIds(Builder $query, array $ids): void
    {
        $query->whereKey($ids);
    }
}
