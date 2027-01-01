<?php

declare(strict_types=1);

namespace Domain\Artifacts\Models;

use App\Engine\Domains\RootModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sharing\Dto\LinkAddress;
use App\Engine\Sharing\Enums\LinkDoor;
use Domain\Artifacts\Resources\ArtifactLinkLeaseResource;
use Domain\Artifacts\Support\ReleaseRules;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Override;

/**
 * The journal's one lease, written first at every change of the address: at which address links open and until when.
 *
 * @property string $id
 * @property Carbon|null $leased_until
 * @property string|null $origin
 * @property LinkDoor|null $door
 * @property string|null $writer_rules
 * @property string|null $viewer_build
 * @property int $revision
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int $oldest_safe_copy
 * @property int $oldest_safe_play
 *
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> running()
 *
 * @mixin \Eloquent
 */
#[Table('artifact_link_lease')]
final class ArtifactLinkLease extends RootModel
{
    private const string ONLY = 'journal';

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'leased_until' => 'datetime',
            'door' => LinkDoor::class,
            'revision' => 'integer',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The revision of the lease now, which a renewal names; 0 while there is none.
     */
    public static function currentRevision(): int
    {
        return (int) self::query()->whereKey(self::ONLY)->value('revision');
    }

    // ----------[ Mutations ]----------

    /**
     * Leases the address for so many seconds of database time, only while the lease is at the revision; false when an
     * address change came in between.
     */
    public static function renew(
        LinkAddress $address,
        string $rules,
        string $viewerBuild,
        int $seconds,
        int $revision,
        int $oldestSafe,
    ): bool {
        self::query()->insertOrIgnore([
            'id' => self::ONLY,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return self::query()->whereKey(self::ONLY)->where('revision', $revision)->update([
            'origin' => $address->origin,
            'door' => $address->door->value,
            'writer_rules' => $rules,
            'viewer_build' => $viewerBuild,
            'oldest_safe_copy' => $oldestSafe,
            'oldest_safe_play' => ReleaseRules::OLDEST_SAFE_PLAY,
            'leased_until' => DB::query()->selectRaw('now() + make_interval(secs => ?)', [$seconds]),
        ]) === 1;
    }

    /**
     * Closes every link now, or those of the door, and has a renewal that read the address before start over. The address
     * stays, so links open again once it is back.
     *
     * @param  Option<LinkDoor>  $door
     */
    public static function pause(Option $door = new None()): void
    {
        self::query()->whereKey(self::ONLY)->update(['revision' => DB::raw('revision + 1')]);

        $leased = self::query()->whereKey(self::ONLY);

        foreach ($door as $only) {
            $leased->where('door', $only->value);
        }

        // The column keeps whole seconds, which would round now up to a moment still ahead.
        $leased->update(['leased_until' => DB::raw("now() - interval '1 second'")]);
    }

    /**
     * Holds the lease until the change is committed, only while it runs for the address and the writer; false when it does
     * not.
     */
    public static function holdFor(string $origin, LinkDoor $door, string $rules): bool
    {
        return self::query()->whereKey(self::ONLY)->running()->where('origin', $origin)->where('door', $door->value)
            ->where('writer_rules', $rules)->update(['revision' => DB::raw('revision')]) === 1;
    }

    // ----------[ Getters ]----------

    /**
     * The address links open at now; none while the lease has run out.
     *
     * @return Option<LinkAddress>
     */
    public static function runningAddress(): Option
    {
        foreach (self::query()->whereKey(self::ONLY)->running()->option() as $lease) {
            return new Some(new LinkAddress($lease->origin, $lease->door));
        }

        return new None();
    }

    /**
     * The address the lease was last given for, also after it ran out; none for one never given.
     *
     * @return Option<string>
     */
    public static function lastOrigin(): Option
    {
        $origin = self::query()->whereKey(self::ONLY)->value('origin');

        return Option::fromValue($origin);
    }

    /**
     * The writer the lease was last given for; none for one never given.
     *
     * @return Option<string>
     */
    public static function lastRules(): Option
    {
        $rules = self::query()->whereKey(self::ONLY)->value('writer_rules');

        return Option::fromValue($rules);
    }

    /**
     * The oldest safe copy the lease was last given for; none for one never given.
     *
     * @return Option<int>
     */
    public static function lastOldestSafeCopy(): Option
    {
        $oldestSafe = self::query()->whereKey(self::ONLY)->value('oldest_safe_copy');

        return Option::fromValue($oldestSafe);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ArtifactLinkLeaseResource
    {
        return ArtifactLinkLeaseResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the query to a lease that still runs, by the time of the database.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function running(Builder $query): void
    {
        $query->whereRaw('leased_until > now()');
    }
}
