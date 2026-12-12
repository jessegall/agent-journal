<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Drivers\Casts\DriverCast;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Sessions\Resources\AgentSessionResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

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
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> onDriver(class-string<Driver> $driver)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('agent_sessions')]
final class AgentSession extends RootModel
{
    /**
     * @column driver class-string<\App\Engine\Drivers\Contracts\Driver>
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['driver' => DriverCast::class];
    }

    // ----------[ Getters ]----------

    public function asResource(): AgentSessionResource
    {
        return AgentSessionResource::from($this);
    }

    // ----------[ Queries ]----------
    /**
     * The actor's session on this driver, made or moved to the provider session the last run reported.
     *
     * @param  class-string<Driver>  $driver
     * @return self
     */
    public static function record(Actor $actor, string $driver, string $providerSessionId): self
    {
        $session = self::query()->forActor($actor)->onDriver($driver)->firstOrNew();
        $session->actor_id = $actor->getKey();
        $session->driver = $driver;
        $session->provider_session_id = $providerSessionId;
        $session->save();

        return $session;
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the sessions to those of the actor.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forActor(Builder $query, Actor $actor): void
    {
        $query->where('actor_id', $actor->getKey());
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
