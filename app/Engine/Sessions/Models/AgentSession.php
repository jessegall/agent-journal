<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Drivers\Casts\DriverCast;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Sessions\Resources\AgentSessionResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Override;

/**
 * An actor's session with one provider program, stored so the next message resumes it.
 *
 * @property string $id
 * @property string $actor_id
 * @property class-string<Driver> $driver
 * @property string $provider_session_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static \App\Engine\Domains\ModelQuery<static> lastUsedFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> ofActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> ofActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> onDriver(class-string<\App\Engine\Drivers\Contracts\Driver> $driver)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('agent_sessions')]
final class AgentSession extends RootModel
{
    use BelongsToOneActor;

    /**
     * @column driver class-string<\App\Engine\Drivers\Contracts\Driver>
     *
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'driver' => DriverCast::class,
        ];
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): AgentSessionResource
    {
        return AgentSessionResource::from($this);
    }

    // ----------[ Queries ]----------

    /**
     * The actor's session on this driver, made or moved to the provider session the last run reported.
     *
     * @param  Actor  $actor
     * @param  class-string<Driver>  $driver
     * @param  string  $providerSessionId
     * @return self
     */
    public static function record(Actor $actor, string $driver, string $providerSessionId): self
    {
        $session = self::query()->ofActor($actor)->onDriver($driver)->firstOrNew();

        $session->actor_id = $actor->getKey();
        $session->driver = $driver;
        $session->provider_session_id = $providerSessionId;

        $session->setUpdatedAt($session->freshTimestamp());

        $session->save();

        return $session;
    }

    // ----------[ Scopes ]----------

    /**
     * Orders the sessions by their last turn, the newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function lastUsedFirst(Builder $query): void
    {
        $query->orderByDesc('updated_at');
    }

    /**
     * Limits the sessions to those on the driver.
     *
     * @param  Builder<self>  $query
     * @param  class-string<Driver>  $driver
     */
    #[Scope]
    protected function onDriver(Builder $query, string $driver): void
    {
        $query->where('driver', $driver::key());
    }
}
