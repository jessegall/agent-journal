<?php

declare(strict_types=1);

namespace Domain\Artifacts\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Settings\Contracts\Settings;
use Carbon\CarbonImmutable;
use Domain\Artifacts\Dto\HeldUpload;
use Domain\Artifacts\Dto\StagedFile;
use Domain\Artifacts\Enums\ArtifactFileType;
use Domain\Artifacts\Events\ArtifactFileReserved;
use Domain\Artifacts\Exceptions\ArtifactRefused;
use Domain\Artifacts\Resources\ArtifactFileResource;
use Domain\Artifacts\Support\ArtifactLimits;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Override;

/**
 * A file of a version: its name, and the digest its bytes are kept under. One without a version holds room for a file
 * that is being published, or waits to be removed.
 *
 * @property string $id
 * @property ClearableOption<string> $artifact_id
 * @property ClearableOption<string> $version_id
 * @property string $actor_id
 * @property ClearableOption<string> $name
 * @property string $digest
 * @property int $size
 * @property ArtifactFileType $type
 * @property ClearableOption<string> $upload_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static \App\Engine\Domains\ModelQuery<static> drawnWith()
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> forDigests(list<string> $digests)
 * @method static \App\Engine\Domains\ModelQuery<static> forVersion(string $versionId)
 * @method static \App\Engine\Domains\ModelQuery<static> named(string $versionId, string $name)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> reservedBy(\App\Engine\Actors\Contracts\Actor $actor, string $artifactId)
 * @method static \App\Engine\Domains\ModelQuery<static> withoutVersionSince(\Carbon\CarbonImmutable $moment)
 *
 * @mixin \Eloquent
 */
#[Table('artifact_files')]
final class ArtifactFile extends RootModel
{
    use BelongsToOneActor;

    /**
     * The setting that holds how many megabytes the files of all artifacts may take.
     */
    public const string ROOM_SETTING = 'artifacts.room_megabytes';

    private const int MEGABYTE = 1024 * 1024;

    /**
     * One actor takes at most one part in so many of the room.
     */
    private const int ACTOR_SHARE = 5;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'artifact_id' => ClearableOption::class,
            'version_id' => ClearableOption::class,
            'name' => ClearableOption::class,
            'upload_id' => ClearableOption::class,
            'type' => ArtifactFileType::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Room for the files of the artifact whose bytes the actor gives, before any version has them, in the order given;
     * refused as a whole when bytes that are not kept yet do not fit the room of all artifacts.
     *
     * @param  Actor  $actor
     * @param  list<HeldUpload>  $uploads
     * @param  Settings  $settings
     * @param  int  $held  the bytes held out of zips, which take room too
     * @param  Option<string>  $artifactId  none for files of an artifact that is not made yet
     * @return list<self>
     */
    public static function reserveAll(
        Actor $actor,
        array $uploads,
        Settings $settings,
        int $held = 0,
        Option $artifactId = new None(),
    ): array {
        $digests = array_values(array_unique(array_map(static fn (HeldUpload $upload): string => $upload->held->digest, $uploads)));
        $kept = self::query()->forDigests($digests)->textsOf('digest');
        $files = [];

        foreach ($uploads as $upload) {
            $files[] = self::reserved($actor, $upload, $artifactId);
        }

        if (array_diff($digests, $kept) !== []) {
            self::assertRoom($actor, $settings, $held);
        }

        foreach ($artifactId as $owner) {
            foreach ($files as $file) {
                $file->raise(new ArtifactFileReserved($file->id, $owner));
            }
        }

        return $files;
    }

    /**
     * The new record of the uploaded file, before any version has it.
     *
     * @param  Actor  $actor
     * @param  HeldUpload  $upload
     * @param  Option<string>  $artifactId
     * @return self
     */
    private static function reserved(Actor $actor, HeldUpload $upload, Option $artifactId = new None()): self
    {
        $file = new self();

        $file->setActor($actor);

        foreach ($artifactId as $owner) {
            $file->setAttribute('artifact_id', $owner);
        }

        $file->digest = $upload->held->digest;
        $file->size = $upload->held->size;
        $file->type = $upload->type;

        foreach ($upload->uploadId as $id) {
            $file->setAttribute('upload_id', $id);
        }

        $file->save();

        return $file;
    }

    /**
     * The file of a finished screen of the version, which has no name and goes when the version does; without a version
     * it waits to be removed.
     *
     * @param  string  $actorId
     * @param  string  $digest
     * @param  int  $size
     * @param  Option<ArtifactVersion>  $version
     */
    public static function finished(string $actorId, string $digest, int $size, Option $version = new None()): void
    {
        $file = new self();

        $file->actor_id = $actorId;
        $file->digest = $digest;
        $file->size = $size;
        $file->type = ArtifactFileType::Finished;

        foreach ($version as $owner) {
            $file->setAttribute('artifact_id', $owner->artifact_id);
            $file->setAttribute('version_id', $owner->id);
        }

        $file->save();
    }

    /**
     * The digest of each of these files by its name.
     *
     * @param  iterable<self>  $files
     * @return array<string, string>
     */
    public static function digestsOf(iterable $files): array
    {
        $digests = [];

        foreach ($files as $file) {
            $digests[$file->name->get()] = $file->digest;
        }

        return $digests;
    }

    /**
     * The same files in another version, whose bytes stay where they are; refused when the version then holds more
     * than one may.
     *
     * @param  iterable<self>  $files
     * @param  ArtifactVersion  $version
     * @param  list<self>  $attached  the files the version has already
     * @return void
     */
    public static function carry(iterable $files, ArtifactVersion $version, array $attached = []): void
    {
        $carried = [...$files];

        self::assertFits([...array_values($carried), ...$attached]);

        $rows = [];

        foreach ($carried as $file) {
            $copy = $file->replicate();

            $copy->setAttribute('version_id', $version->id);

            $rows[] = [
                ...$copy->getAttributes(),
                'id' => $copy->newUniqueId(),
                'created_at' => $version->created_at,
                'updated_at' => $version->created_at,
            ];
        }

        self::query()->insert($rows);
    }

    /**
     * Gives the version the room that was taken for each of the files; refused when one of them has none any more.
     *
     * @param  ArtifactVersion  $version
     * @param  Actor  $actor
     * @param  list<StagedFile>  $files
     * @return list<self>
     */
    public static function attachStaged(ArtifactVersion $version, Actor $actor, array $files): array
    {
        $ids = array_column($files, 'fileId');
        $held = self::query()->whereKey($ids)->where('actor_id', $actor->actorId())
            ->orderBy('id')->inParts()->keyBy('id')->collect();

        $attached = [];

        foreach ($files as $staged) {
            $file = $held->get($staged->fileId) ?? throw ArtifactRefused::expired($staged->path);

            if (! $file->attachTo($version, $staged->path)) {
                throw ArtifactRefused::expired($staged->path);
            }

            $attached[] = $file;
        }

        return $attached;
    }

    // ----------[ Mutations ]----------

    /**
     * Gives the reserved file to the version under the name; false when the room was given back meanwhile.
     */
    public function attachTo(ArtifactVersion $version, string $name): bool
    {
        $attached = self::query()->whereKey($this->id)->whereNull('version_id')
            ->update([
                'artifact_id' => $version->artifact_id,
                'version_id' => $version->id,
                'name' => $name,
            ]);

        if ($attached !== 1) {
            return false;
        }

        $this->setAttribute('artifact_id', $version->artifact_id);

        $this->version_id = $version->id;
        $this->name = $name;

        $this->syncOriginalAttributes(['artifact_id', 'version_id', 'name']);

        return true;
    }

    /**
     * Gives back the room of those of the files that still belong to no version, and gives their digests.
     *
     * @param  list<string>  $ids
     * @return list<string>
     */
    public static function release(array $ids): array
    {
        $unused = self::query()->whereKey($ids)->whereNull('version_id');
        $digests = (clone $unused)->textsOf('digest');

        $unused->delete();

        return array_values(array_unique($digests));
    }

    /**
     * Takes the version off one finished file of it with the digest, so it waits to be removed.
     */
    public static function detachFinished(string $versionId, string $digest): void
    {
        $file = self::query()->where('version_id', $versionId)->where('digest', $digest)
            ->where('type', ArtifactFileType::Finished)
            ->orderBy('id')
            ->first();

        if ($file === null) {
            return;
        }

        self::query()->whereKey($file->id)->update([
            'artifact_id' => null,
            'version_id' => null,
        ]);
    }

    // ----------[ Getters ]----------

    /**
     * How many bytes the kept files take, each digest once, those of one actor when it is given.
     *
     * @param  Option<string>  $actorId
     * @return int
     */
    public static function bytesKept(Option $actorId = new None()): int
    {
        $files = self::query()->select(['digest', 'size'])->distinct();

        foreach ($actorId as $id) {
            $files->where('actor_id', $id);
        }

        $kept = $files->toBase();

        return (int) self::query()->getQuery()->newQuery()->fromSub($kept, 'kept')->sum('size');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ArtifactFileResource
    {
        return ArtifactFileResource::from($this);
    }

    /**
     * Whether so many more bytes still fit the room of all artifacts.
     */
    public static function hasRoomFor(int $bytes, Settings $settings): bool
    {
        return self::bytesKept() + $bytes <= $settings->numberOf(self::ROOM_SETTING) * self::MEGABYTE;
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a version that holds more files, screens or bytes than one may.
     *
     * @param  list<self>  $files
     */
    private static function assertFits(array $files): void
    {
        $screens = array_filter($files, static fn (self $file): bool => $file->type->is(ArtifactFileType::Screen));
        $bytes = array_sum(array_map(static fn (self $file): int => $file->size, $files));

        if (count($files) > ArtifactLimits::FILE_LIMIT) {
            throw ArtifactRefused::tooManyFiles(ArtifactLimits::FILE_LIMIT);
        }

        if (count($screens) > ArtifactLimits::SCREEN_LIMIT) {
            throw ArtifactRefused::tooManyScreens(ArtifactLimits::SCREEN_LIMIT);
        }

        if ($bytes > ArtifactLimits::VERSION_BYTE_LIMIT) {
            throw ArtifactRefused::versionTooLarge(ArtifactLimits::VERSION_BYTE_LIMIT);
        }
    }

    /**
     * Refuses once the kept files take more than the room of all artifacts, or those of the actor more than one actor's
     * share of it.
     */
    private static function assertRoom(Actor $actor, Settings $settings, int $held): void
    {
        $megabytes = $settings->numberOf(self::ROOM_SETTING);

        if (self::bytesKept(new Some($actor->actorId())) * self::ACTOR_SHARE > $megabytes * self::MEGABYTE) {
            throw ArtifactRefused::actorRoomFull($megabytes);
        }

        if (self::bytesKept() + $held > $megabytes * self::MEGABYTE) {
            throw ArtifactRefused::roomFull($megabytes);
        }
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the files to those the version names, without the finished screens.
     *
     * @param  Builder<self>  $query
     * @param  string  $versionId
     */
    #[Scope]
    protected function forVersion(Builder $query, string $versionId): void
    {
        $query->where('version_id', $versionId)->whereNotNull('name');
    }

    /**
     * Limits the files to those a screen drawn with a design system takes.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function drawnWith(Builder $query): void
    {
        $query->whereIn('type', [ArtifactFileType::Tokens, ArtifactFileType::Bundle, ArtifactFileType::Font]);
    }

    /**
     * Limits the files to the one of the version with the name.
     *
     * @param  Builder<self>  $query
     * @param  string  $versionId
     * @param  string  $name
     */
    #[Scope]
    protected function named(Builder $query, string $versionId, string $name): void
    {
        $query->where('version_id', $versionId)->where('name', $name);
    }

    /**
     * Limits the files to those with one of the digests.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $digests
     */
    #[Scope]
    protected function forDigests(Builder $query, array $digests): void
    {
        $query->whereIn('digest', $digests);
    }

    /**
     * Limits the files to the room the actor holds for the artifact.
     *
     * @param  Builder<self>  $query
     * @param  Actor  $actor
     * @param  string  $artifactId
     */
    #[Scope]
    protected function reservedBy(Builder $query, Actor $actor, string $artifactId): void
    {
        $query->whereNull('version_id')->where('artifact_id', $artifactId)->where('actor_id', $actor->actorId())
            ->orderBy('id');
    }

    /**
     * Limits the files to those without a version that were made before the moment, the oldest first.
     *
     * @param  Builder<self>  $query
     * @param  CarbonImmutable  $moment
     */
    #[Scope]
    protected function withoutVersionSince(Builder $query, CarbonImmutable $moment): void
    {
        $query->whereNull('version_id')->where('created_at', '<', $moment)->orderBy('created_at');
    }
}
