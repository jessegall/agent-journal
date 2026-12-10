<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Models;

use App\Deprecated\Access\Models\User;
use App\Deprecated\Actors\PresenceWindow;
use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\Sessions\Events\UserPresenceConfirmed;
use App\Deprecated\Sessions\Resources\UserPresenceResource;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $user_id
 * @property CarbonImmutable $last_heartbeat_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read RecordMetadata $record_metadata
 * @property-read User $user
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class UserPresence extends JournalModel
{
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
     * The user's one record, made at the first heartbeat. The caller has asked, under the user's lock, that the user
     * has none yet.
     */
    public static function create(string $userId, CarbonImmutable $time): void
    {
        $presence = new self();
        $presence->user_id = $userId;
        $presence->last_heartbeat_at = $time;
        $presence->saveAndAssert();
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

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): UserPresenceResource
    {
        return UserPresenceResource::from($this);
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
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
