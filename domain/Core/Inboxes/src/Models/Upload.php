<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ChildModel;
use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\Contracts\ApiRecordProvider;
use App\Engine\Domains\QueryLimit;
use App\Engine\Domains\QueryPlans\Attributes\ReadsWholeTable;
use App\Engine\Options\ClearableOption;
use App\Engine\Search\Attributes\WrittenBy;
use Carbon\CarbonInterface;
use Domain\Core\Inboxes\Data\CreateUploadData;
use Domain\Core\Inboxes\Events\UploadAttached;
use Domain\Core\Inboxes\Events\UploadCreated;
use Domain\Core\Inboxes\Events\UploadDeleted;
use Domain\Core\Inboxes\Events\UploadShared;
use Domain\Core\Inboxes\Exceptions\InboxRefused;
use Domain\Core\Inboxes\Models\Concerns\Api\UploadRelationApi;
use Domain\Core\Inboxes\Models\Concerns\BelongsToInbox;
use Domain\Core\Inboxes\Resources\UploadResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Override;

/**
 * A file stored in an inbox, given to a message when the message is written.
 *
 * @implements ApiRecordProvider<UploadResource>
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
 * @property Carbon|null $expires_at
 * @property-read Message|null $message
 * @property-read Inbox $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> containingWords(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> expired(\Carbon\CarbonInterface $moment)
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> holdingTerms(list<string> $attributes, \App\Engine\Search\Dto\SearchTerms $terms)
 * @method static \App\Engine\Domains\ModelQuery<static> holdingWordsIn(list<string> $attributes, string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> inInbox(string|list<string> $inboxId)
 * @method static \App\Engine\Domains\ModelQuery<static> inInboxOf(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> namedFirst(string $words)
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
#[ReadsWholeTable('only when a file is deleted, to see that no other upload keeps it', ['uploads'])]
#[WrittenBy]
final class Upload extends ChildModel implements ApiRecordProvider
{
    use BelongsToInbox;
    use BelongsToOneActor;
    use MatchesWords;
    use UploadRelationApi {
        assignMessage as private __assignMessage;
    }

    protected const string WORDS_COLUMN = 'name';

    /**
     * What is for the journal alone and never sent out.
     *
     * @var list<string>
     */
    protected $hidden = ['expires_at'];

    /**
     * The start of the MIME type of every image.
     */
    public const string IMAGE_MIME_PREFIX = 'image/';

    public const string|null UPDATED_AT = null;

    /**
     * The disk on the uploads volume every upload is stored on.
     */
    public const string DISK = 'uploads';

    /**
     * The folder of the uploads disk that holds the files anyone may use.
     */
    public const string SHARED_FOLDER = 'shared';

    /**
     * The folder of an agent's container that holds the uploaded files.
     */
    private const string CONTAINER_FOLDER = '/uploads';

    /**
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'message_id' => ClearableOption::class,
            'expires_at' => 'datetime',
        ];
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

        $staged = $data->stagedFile();

        $upload->stored_path = $staged->moveInto($folder);

        $upload->getConnection()->afterCommit($staged->keep(...));

        $upload->save();

        $upload->raise(new UploadCreated($inbox->id, $upload->id));

        return $upload;
    }

    /**
     * Deletes each file once the change is saved and no upload uses it any more; the database removes the rows of a
     * deleted message or chat by itself, so their files are named here before that.
     *
     * @param  list<string>  $paths
     */
    public static function deleteFilesOnceUnused(array $paths): void
    {
        if ($paths === []) {
            return;
        }

        $model = new self();
        $connection = $model->getConnection();

        // The parent may be gone by then, so the table itself says which files another upload still uses.
        $connection->afterCommit(static function () use ($paths, $connection, $model): void {
            foreach (array_chunk(array_values(array_unique($paths)), QueryLimit::RECORD_LIMIT) as $part) {
                $uploads = $connection->table($model->getTable())->whereIn('stored_path', $part);
                $used = $uploads->distinct()->pluck('stored_path')->all();

                self::disk()->delete(array_values(array_diff($part, $used)));
            }
        });
    }

    // ----------[ Mutations ]----------

    /**
     * Attaches the upload to the message it was stored for; only its inbox calls it.
     */
    public function assignMessage(Message $message): void
    {
        $this->expires_at = null;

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

        self::disk()->copy($this->stored_path, $sharedPath);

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
        self::deleteFilesOnceUnused([$this->stored_path]);

        $this->delete();

        $this->raise(new UploadDeleted($this->inbox_id, $this->id));
    }

    /**
     * Lets the file go at the moment given, unless a message or another record names it first.
     */
    public function expireAt(Carbon $moment): void
    {
        $this->expires_at = $moment;

        $this->save();
    }

    /**
     * Keeps the files for good.
     *
     * @param  list<string>  $uploadIds
     */
    public static function keep(array $uploadIds): void
    {
        self::queryUnder(Inbox::query())->whereKey($uploadIds)->whereNotNull('expires_at')->update([
            'expires_at' => null,
        ]);
    }

    /**
     * Keeps for good the files the text names as upload:id.
     */
    public static function keepNamedIn(string $text): void
    {
        if (preg_match_all('/\bupload:([0-9a-z]{26})\b/i', $text, $named) > 0) {
            self::keep(array_values(array_unique($named[1])));
        }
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

    // ----------[ Getters ]----------

    /**
     * The disk the files lie on.
     */
    public static function disk(): FilesystemAdapter
    {
        return Storage::disk(self::DISK);
    }

    /**
     * Where an agent's container has the file or folder at the path on the uploads disk.
     */
    public static function containerPathOf(string $storedPath): string
    {
        return self::CONTAINER_FOLDER.'/'.$storedPath;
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
     * Deletes the stored file once the change is saved, so a change that fails loses nothing.
     */
    private function deleteFileOnCommit(string $path): void
    {
        $this->getConnection()->afterCommit(static fn (): bool => self::disk()->delete($path));
    }

    /**
     * Deletes the stored file when the change is not saved, so nothing is left of it.
     */
    private function deleteFileOnRollback(string $path): void
    {
        $this->getConnection()->afterRollBack(static fn (): bool => self::disk()->delete($path));
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps the files whose moment to go has come.
     *
     * @param  Builder<self>  $query
     * @param  CarbonInterface  $moment
     */
    #[Scope]
    protected function expired(Builder $query, CarbonInterface $moment): void
    {
        $query->where('expires_at', '<=', $moment);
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
