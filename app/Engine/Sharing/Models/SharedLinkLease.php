<?php

declare(strict_types=1);

namespace App\Engine\Sharing\Models;

use App\Engine\Domains\RootModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sharing\Dto\LinkAddress;
use App\Engine\Sharing\Enums\LinkDoor;
use App\Engine\Sharing\Resources\SharedLinkLeaseResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Override;

/**
 * The journal's one lease of shared pages: at which address they open, until when and of which types.
 *
 * @property string $id
 * @property Carbon|null $leased_until
 * @property string|null $origin
 * @property string|null $door
 * @property string|null $viewer_build
 * @property string|null $writer_rules
 * @property int|null $oldest_safe_copy
 * @property array<array-key, mixed>|null $types
 * @property int $revision
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> running()
 *
 * @mixin \Eloquent
 */
#[Table('shared_link_lease')]
final class SharedLinkLease extends RootModel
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
            'types' => 'array',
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

    /**
     * The lease as it stands, running or not; none before the first one.
     *
     * @return Option<self>
     */
    public static function current(): Option
    {
        return self::findById(self::ONLY);
    }

    // ----------[ Mutations ]----------

    /**
     * Leases the address for so many seconds of database time, only while the lease is at the revision; false when a
     * pause came in between.
     *
     * @param  LinkAddress  $address
     * @param  list<string>  $types  the record types whose pages may open
     * @param  string  $rules  the writer as it is now
     * @param  int  $oldestSafe  the oldest page a link may still show
     * @param  string  $viewerBuild
     * @param  int  $seconds
     * @param  int  $revision  the lease as it was before the address was read
     * @return bool
     */
    public static function renew(
        LinkAddress $address,
        array $types,
        string $rules,
        int $oldestSafe,
        string $viewerBuild,
        int $seconds,
        int $revision,
    ): bool {
        self::query()->insertOrIgnore([
            'id' => self::ONLY,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return self::query()->whereKey(self::ONLY)->where('revision', $revision)->update([
            'origin' => $address->origin,
            'door' => $address->door->value,
            'types' => json_encode($types, JSON_THROW_ON_ERROR),
            'writer_rules' => $rules,
            'oldest_safe_copy' => $oldestSafe,
            'viewer_build' => $viewerBuild,
            'leased_until' => DB::query()->selectRaw('now() + make_interval(secs => ?)', [$seconds]),
        ]) === 1;
    }

    /**
     * Closes every shared page now, and has a renewal that read the address before start over. With a door given, only a
     * lease through that door is closed.
     *
     * @param  Option<LinkDoor>  $door
     */
    public static function pause(Option $door = new None()): void
    {
        $lease = self::query()->whereKey(self::ONLY);

        foreach ($door as $only) {
            $lease->where('door', $only->value);
        }

        // The column keeps whole seconds, which would round now up to a moment still ahead.
        $lease->update([
            'revision' => DB::raw('revision + 1'),
            'leased_until' => DB::raw("now() - interval '1 second'"),
        ]);
    }

    /**
     * Holds the lease until the change is committed, only while it runs for the address and the writer and opens the
     * type; false when it does not.
     */
    public static function holdFor(LinkAddress $address, string $rules, string $type): bool
    {
        return self::query()->whereKey(self::ONLY)->running()
            ->where('origin', $address->origin)
            ->where('door', $address->door->value)
            ->where('writer_rules', $rules)
            ->whereRaw('types @> jsonb_build_array(?::text)', [$type])
            ->update(['revision' => DB::raw('revision')]) === 1;
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): SharedLinkLeaseResource
    {
        return SharedLinkLeaseResource::from($this);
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
