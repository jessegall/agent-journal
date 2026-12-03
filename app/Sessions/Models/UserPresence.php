<?php

declare(strict_types=1);

namespace App\Sessions\Models;

use App\Actors\PresenceWindow;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Records\Contracts\ReadableModel;
use App\Sessions\Events\UserPresenceConfirmed;
use App\Sessions\Resources\UserPresenceResource;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $id
 * @property string $user_id
 * @property CarbonImmutable $last_heartbeat_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @mixin \Eloquent
 */
final class UserPresence extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use Linkable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'last_heartbeat_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The user's one row, made at this heartbeat on the first heartbeat and locked; two first heartbeats at once still leave one row.
     */
    public static function create(string $userId, CarbonImmutable $time): self
    {
        $presence = new self();
        $presence->user_id = $userId;
        $presence->last_heartbeat_at = $time;
        $presence->setAttribute($presence->getKeyName(), $presence->newUniqueId());
        $presence->insertIfAbsent();

        return self::findLockedOfUser($userId);
    }

    // ----------[ Mutations ]----------

    /**
     * The user was seen at this heartbeat.
     */
    public function heartbeatAt(CarbonImmutable $time): void
    {
        $this->last_heartbeat_at = $time;
        $this->saveAndAssert();
        $this->raise(new UserPresenceConfirmed($this->id));
    }

    // ----------[ Transformers ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): UserPresenceResource
    {
        return UserPresenceResource::from($this);
    }

    // ----------[ Queries ]----------

    /**
     * The user's presence, locked until the transaction ends.
     */
    public static function findLockedOfUser(string $userId): self
    {
        return self::query()->ofUser($userId)->lockForUpdate()->sole();
    }

    // ----------[ Scopes ]----------

    /**
     * The rows whose heartbeat still counts at the observation time: the heartbeat plus the window is strictly later.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function freshAt(Builder $query, CarbonImmutable $observedAt, PresenceWindow $window): void
    {
        $query->where('last_heartbeat_at', '>', $observedAt->subSeconds($window->presenceSeconds));
    }

    /**
     * The user's presence.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofUser(Builder $query, string $userId): void
    {
        $query->where('user_id', $userId);
    }

    /**
     * The rows of any of the given users.
     *
     * @param  Builder<self>  $query
     * @param  array<array-key, string>|Builder<covariant Model>|Closure  $ids
     */
    #[Scope]
    protected function ofUsers(Builder $query, array|Builder|Closure $ids): void
    {
        $query->whereIn('user_id', $ids);
    }
}
