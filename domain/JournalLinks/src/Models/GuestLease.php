<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Models;

use App\Engine\Domains\DomainModel;
use Domain\JournalLinks\Dto\StandingAddress;
use Domain\JournalLinks\Resources\GuestLeaseResource;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\WithoutIncrementing;
use Illuminate\Support\Carbon;
use Override;

/**
 * The address guests can reach the journal at now, and until when the guest program may answer there.
 *
 * @property string $id
 * @property string $host
 * @property string $door
 * @property string $viewer_build
 * @property Carbon|null $leased_until
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[WithoutIncrementing]
#[Table('journal_guest_lease')]
final class GuestLease extends DomainModel
{
    /**
     * The one lease of the journal.
     */
    private const string ID = 'journal';

    /**
     * @column leased_until \Illuminate\Support\Carbon|null
     *
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return ['leased_until' => 'datetime'];
    }

    /**
     * Leases the address to the guest program of the build for so many seconds.
     */
    public static function create(StandingAddress $address, string $build, int $seconds): self
    {
        $lease = self::query()->whereKey(self::ID)->option()->getOrCall(static fn (): self => new self());

        $lease->id = self::ID;
        $lease->host = $address->host;
        $lease->door = $address->isTunnel ? 'tunnel' : 'direct';
        $lease->viewer_build = $build;
        $lease->leased_until = Carbon::now()->addSeconds($seconds);

        $lease->save();

        return $lease;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): GuestLeaseResource
    {
        return GuestLeaseResource::from(['id' => $this->id]);
    }
}
