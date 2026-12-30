<?php

declare(strict_types=1);

namespace Domain\Artifacts\Models;

use App\Authorization\WithoutPolicy;
use App\Engine\Domains\RootModel;
use Domain\Artifacts\Resources\ArtifactFileRemovalResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Override;

/**
 * A kept file whose removal is owed: its digest, and the moment from which it is removed when nothing names it.
 *
 * @property string $id
 * @property string $digest
 * @property Carbon $not_before
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static \App\Engine\Domains\ModelQuery<static> due()
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('artifact_file_removals')]
#[WithoutPolicy('Only the journal itself removes files; nobody sees a removal.')]
final class ArtifactFileRemoval extends RootModel
{
    /**
     * How long bytes that are written but not named yet are left alone.
     */
    private const int NAMING_MINUTES = 60;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return ['not_before' => 'datetime'];
    }

    // ----------[ Constructors ]----------

    /**
     * Owes the removal of the files of the digests from now; a digest that is owed already keeps its moment.
     *
     * @param  list<string>  $digests
     */
    public static function owe(array $digests): void
    {
        self::query()->insertOrIgnore(array_map(
            static fn (string $digest): array => self::rowOf($digest, Carbon::now()),
            array_values(array_unique($digests)),
        ));
    }

    /**
     * Owes the removal of the file of the digest after the time it takes to name it, over an earlier moment.
     */
    public static function defer(string $digest): void
    {
        self::query()->upsert(
            [self::rowOf($digest, Carbon::now()->addMinutes(self::NAMING_MINUTES))],
            ['digest'],
            ['not_before', 'updated_at'],
        );
    }

    // ----------[ Mutations ]----------

    /**
     * Ends what is owed for those of the digests whose moment has come.
     *
     * @param  list<string>  $digests
     */
    public static function settle(array $digests): void
    {
        self::query()->due()->whereIn('digest', $digests)->delete();
    }

    // ----------[ Getters ]----------

    /**
     * The digests whose moment has come, the longest owed first.
     *
     * @param  int  $limit
     * @return list<string>
     */
    public static function dueDigests(int $limit): array
    {
        return self::query()->due()->orderBy('not_before')->limit($limit)->textsOf('digest');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ArtifactFileRemovalResource
    {
        return ArtifactFileRemovalResource::from($this);
    }

    // ----------[ Internals ]----------

    /**
     * @param  string  $digest
     * @param  Carbon  $notBefore
     * @return array<string, mixed>
     */
    private static function rowOf(string $digest, Carbon $notBefore): array
    {
        $now = Carbon::now();

        return [
            'id' => new self()->newUniqueId(),
            'digest' => $digest,
            'not_before' => $notBefore,
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the removals to those whose moment has come.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function due(Builder $query): void
    {
        $query->where('not_before', '<=', Carbon::now());
    }
}
