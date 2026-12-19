<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ChildModel;
use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Inboxes\Contracts\PreviewableUpload;
use Domain\Core\Inboxes\Data\CreateUploadData;
use Domain\Core\Inboxes\Dto\UploadFolder;
use Domain\Core\Inboxes\Events\UploadAttached;
use Domain\Core\Inboxes\Events\UploadCreated;
use Domain\Core\Inboxes\Events\UploadDeleted;
use Domain\Core\Inboxes\Events\UploadShared;
use Domain\Core\Inboxes\Exceptions\InboxRefused;
use Domain\Core\Inboxes\Models\Concerns\Api\UploadRelationApi;
use Domain\Core\Inboxes\Resources\UploadResource;
use Domain\Core\Inboxes\Support\ShownFileHeaderBuilder;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Override;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * A file stored in an inbox, given to a message when the message is written.
 *
 * @property string $id
 * @property string $inbox_id
 * @property ClearableOption<string> $message_id
 * @property string $actor_id
 * @property string $name
 * @property string $mime_type
 * @property int $size
 * @property string $stored_path
 * @property Carbon $created_at
 * @property-read Message|null $message
 * @property-read Inbox $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> containingWords(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forMessages(list<string> $messageIds)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> withExtensions(list<string> $extensions)
 * @method static \App\Engine\Domains\ModelQuery<static> withMimeTypePrefix(string $prefix)
 * @method static \App\Engine\Domains\ModelQuery<static> withoutTypes(string $prefix, list<string> $extensions)
 *
 * @mixin \Eloquent
 */
#[Table('uploads')]
final class Upload extends ChildModel implements PreviewableUpload
{
    use BelongsToOneActor;
    use MatchesWords;
    use UploadRelationApi {
        assignMessage as private __assignMessage;
    }

    /**
     * The words column.
     */
    protected const string WORDS_COLUMN = 'name';

    /**
     * The start of the MIME type of every image.
     */
    public const string IMAGE_MIME_PREFIX = 'image/';

    /**
     * The MIME type of a PDF.
     */
    private const string PDF_MIME_TYPE = 'application/pdf';

    /**
     * The start of the MIME type of a file that is text.
     */
    private const string TEXT_MIME_PREFIX = 'text/';

    /**
     * The MIME types of files that are text though their type does not say so.
     */
    private const array TEXT_MIME_TYPES = ['application/json', 'application/xml', 'application/x-yaml'];

    /**
     * The most bytes of a text file read whole.
     */
    private const int READABLE_SIZE_LIMIT = 100_000;

    /**
     * The largest image or sound, in bytes, an agent is given whole.
     */
    private const int MEDIA_SIZE_LIMIT = 5_000_000;

    /**
     * What the MIME type of an image or a sound starts with.
     */
    private const array MEDIA_MIME_PREFIXES = [self::IMAGE_MIME_PREFIX, 'audio/'];

    /**
     * The updated at.
     */
    public const string|null UPDATED_AT = null;

    /**
     * The disk on the uploads volume every upload is stored on.
     */
    private const string DISK = 'uploads';

    /**
     * The folder of the uploads disk that holds the files anyone may use.
     */
    public const string SHARED_FOLDER = 'shared';

    /**
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return ['message_id' => ClearableOption::class];
    }

    // ----------[ Constructors ]----------

    /**
     * A file an actor stores in the inbox before writing the message it belongs to.
     */
    public static function create(Inbox $inbox, Actor $actor, CreateUploadData $data): self
    {
        $file = $data->file;
        $upload = new self();

        $upload->setInbox($inbox);

        $upload->setActor($actor);

        $upload->name = $file->getClientOriginalName();
        $upload->mime_type = (string) $file->getMimeType();
        $upload->size = (int) $file->getSize();

        $folder = $inbox->uploadFolder().'/'.Str::ulid();

        $upload->stored_path = (string) Storage::disk(self::DISK)->putFileAs($folder, $file, basename($upload->name));

        $upload->deleteFileOnRollback($upload->stored_path);

        $upload->save();

        $upload->raise(new UploadCreated($inbox->id, $upload->id));

        return $upload;
    }

    // ----------[ Mutations ]----------

    /**
     * Attaches the upload to the message it was stored for; only its inbox calls it.
     */
    public function assignMessage(Message $message): void
    {
        $this->__assignMessage($message);

        $this->raise(new UploadAttached($this->inbox_id, $this->id, $message->id));
    }

    /**
     * Moves the file to the shared folder, where every agent finds it; the first copy goes once the move is saved.
     */
    public function share(): void
    {
        $this->assertNotShared();

        $sharedPath = self::SHARED_FOLDER.'/'.Str::ulid().'/'.basename($this->stored_path);

        Storage::disk(self::DISK)->copy($this->stored_path, $sharedPath);

        $this->deleteFileOnRollback($sharedPath);
        $this->deleteFileOnCommit($this->stored_path);

        $this->stored_path = $sharedPath;

        $this->save();

        $this->raise(new UploadShared($this->inbox_id, $this->id));
    }

    /**
     * Deletes the file, and its stored copy once that is saved.
     */
    public function deleteWithFile(): void
    {
        $this->deleteFileOnCommit($this->stored_path);

        $this->delete();

        $this->raise(new UploadDeleted($this->inbox_id, $this->id));
    }

    /**
     * The file's text, for a text file small enough to read whole; none for any other file.
     *
     * @return Option<string>
     */
    #[Override]
    public function readableText(): Option
    {
        if (! $this->isReadableWhole()) {
            return None::create();
        }

        return Option::fromValue(Storage::disk(self::DISK)->get($this->stored_path));
    }

    /**
     * The bytes of an image or a sound small enough to give an agent whole; none for any other file.
     *
     * @return Option<string>
     */
    public function mediaContent(): Option
    {
        $isSmall = $this->size <= self::MEDIA_SIZE_LIMIT;

        if (! $this->isGiven($isSmall)) {
            return None::create();
        }

        return Option::fromValue(Storage::disk(self::DISK)->get($this->stored_path));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function textStart(int $bytes): Option
    {
        if (! $this->isReadable()) {
            return None::create();
        }

        return $this->startOfStoredFile($bytes);
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<Inbox, $this>
     */
    #[Override]
    public function root(): BelongsTo
    {
        return $this->belongsTo(Inbox::class, 'inbox_id');
    }

    /**
     * The message of the upload.
     *
     * @return BelongsTo<Message, $this>
     */
    public function message(): BelongsTo
    {
        return $this->belongsTo(Message::class);
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the file lies in the shared folder.
     */
    public function isShared(): bool
    {
        return str_starts_with($this->stored_path, self::SHARED_FOLDER.'/');
    }

    /**
     * Whether the file's copy is still on the uploads disk.
     */
    #[Override]
    public function isStored(): bool
    {
        return Storage::disk(self::DISK)->exists($this->stored_path);
    }

    /**
     * Whether the file is text, by its MIME type.
     */
    #[Override]
    public function isText(): bool
    {
        $hasTextType = str_starts_with($this->mime_type, self::TEXT_MIME_PREFIX);

        return $hasTextType || in_array($this->mime_type, self::TEXT_MIME_TYPES, true);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isImage(): bool
    {
        return str_starts_with($this->mime_type, self::IMAGE_MIME_PREFIX);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isPdf(): bool
    {
        return $this->mime_type === self::PDF_MIME_TYPE;
    }

    // ----------[ Getters ]----------

    /**
     * The folder of the name on the uploads disk, made when it is not there yet.
     */
    public static function storedFolder(string $name): UploadFolder
    {
        $disk = Storage::disk(self::DISK);

        $disk->makeDirectory($name);

        return UploadFolder::on($disk, $name);
    }

    /**
     * The stored file as a download under its own name.
     */
    public function download(): StreamedResponse
    {
        return Storage::disk(self::DISK)->download($this->stored_path, $this->name);
    }

    /**
     * The stored file for the browser to show: an image or a PDF in place under its own type, any other file as a
     * download.
     */
    public function show(): StreamedResponse
    {
        if (! $this->isShownInline()) {
            return $this->download();
        }

        $headers = ShownFileHeaderBuilder::of($this);

        return Storage::disk(self::DISK)->response($this->stored_path, $this->name, $headers);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileId(): string
    {
        return $this->id;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function uploaderId(): string
    {
        return $this->actor_id;
    }

    /**
     * The file's name, with its extension.
     */
    #[Override]
    public function fileName(): string
    {
        return $this->name;
    }

    /**
     * The extension of the file's name in small letters; empty for a name without one.
     */
    #[Override]
    public function fileExtension(): string
    {
        $extension = pathinfo($this->name, PATHINFO_EXTENSION);

        return mb_strtolower($extension);
    }

    /**
     * The file's MIME type.
     */
    #[Override]
    public function mimeType(): string
    {
        return $this->mime_type;
    }

    /**
     * The file's size in bytes.
     */
    #[Override]
    public function fileSize(): int
    {
        return $this->size;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): UploadResource
    {
        return UploadResource::from($this);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses to share a file that is shared already.
     */
    private function assertNotShared(): void
    {
        if ($this->isShared()) {
            throw InboxRefused::uploadShared($this->id);
        }
    }

    // ----------[ Internals ]----------

    /**
     * Whether it is small.
     */
    private function isSmall(): bool
    {
        return $this->size <= self::READABLE_SIZE_LIMIT;
    }

    /**
     * Whether it is given.
     */
    private function isGiven(bool $isSmall): bool
    {
        return $isSmall && $this->isMedia() && $this->isStored();
    }

    /**
     * Whether it is media.
     */
    private function isMedia(): bool
    {
        return Str::startsWith($this->mime_type, self::MEDIA_MIME_PREFIXES);
    }

    /**
     * Whether it is readable.
     */
    private function isReadable(): bool
    {
        return $this->isText() && $this->isStored();
    }

    /**
     * Whether it is a stored text file small enough to read whole.
     */
    private function isReadableWhole(): bool
    {
        return $this->isReadable() && $this->isSmall();
    }

    /**
     * Whether it is shown inline.
     */
    private function isShownInline(): bool
    {
        return $this->isImage() || $this->isPdf();
    }

    /**
     * The first bytes of the stored file as text, or none when it cannot be read.
     *
     * @param  positive-int  $bytes
     * @return Option<string>
     */
    private function startOfStoredFile(int $bytes): Option
    {
        $stream = Storage::disk(self::DISK)->readStream($this->stored_path);

        if (! is_resource($stream)) {
            return None::create();
        }

        $start = fread($stream, $bytes);

        fclose($stream);

        if ($start === false) {
            return None::create();
        }

        return new Some(mb_scrub($start));
    }

    /**
     * Deletes the stored file once the change is saved, so a change that fails loses nothing.
     */
    private function deleteFileOnCommit(string $path): void
    {
        $this->getConnection()->afterCommit(static fn (): bool => Storage::disk(self::DISK)->delete($path));
    }

    /**
     * Deletes the stored file when the change is not saved, so nothing is left of it.
     */
    private function deleteFileOnRollback(string $path): void
    {
        $this->getConnection()->afterRollBack(static fn (): bool => Storage::disk(self::DISK)->delete($path));
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the query to those of these messages.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $messageIds
     */
    #[Scope]
    protected function forMessages(Builder $query, array $messageIds): void
    {
        $query->whereIn($this->qualifyColumn('message_id'), $messageIds);
    }

    /**
     * Limits the query to the files whose MIME type starts with the text, such as image/.
     *
     * @param  Builder<self>  $query
     * @param  string  $prefix
     */
    #[Scope]
    protected function withMimeTypePrefix(Builder $query, string $prefix): void
    {
        $pattern = $prefix.'%';

        $query->whereLike($this->qualifyColumn('mime_type'), $pattern);
    }

    /**
     * Limits the query to the files whose name ends in one of the extensions.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $extensions
     */
    #[Scope]
    protected function withExtensions(Builder $query, array $extensions): void
    {
        $column = $this->qualifyColumn('name');

        $query->where(static function (Builder $matching) use ($column, $extensions): void {
            foreach ($extensions as $extension) {
                $pattern = '%.'.$extension;

                $matching->orWhereLike($column, $pattern);
            }
        });
    }

    /**
     * Limits the query to the files whose MIME type does not start with the text and whose name ends in none of the
     * extensions.
     *
     * @param  Builder<self>  $query
     * @param  string  $prefix
     * @param  list<string>  $extensions
     */
    #[Scope]
    protected function withoutTypes(Builder $query, string $prefix, array $extensions): void
    {
        $column = $this->qualifyColumn('name');
        $typePattern = $prefix.'%';

        $query->whereNotLike($this->qualifyColumn('mime_type'), $typePattern);

        foreach ($extensions as $extension) {
            $namePattern = '%.'.$extension;

            $query->whereNotLike($column, $namePattern);
        }
    }
}
