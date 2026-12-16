<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Models;

use App\Casts\OptionCast;
use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Drivers\Casts\DriverCast;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Data\ProgramImageData;
use App\Engine\Sessions\Dto\RecordAgentSession;
use App\Engine\Sessions\Models\Concerns\UsesProgramImage;
use App\Engine\Sessions\Resources\AgentSessionResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Override;
use PhpOption\Option;

/**
 * An actor's session with one provider program, stored so the next message resumes it.
 *
 * @property string $id
 * @property string $actor_id
 * @property class-string<Driver> $driver
 * @property string $provider_session_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Option<ProgramImageData> $program_image
 * @property int $version
 *
 * @method static \App\Engine\Domains\ModelQuery<static> lastUsedFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> ofActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> ofActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> onDriver(class-string<\App\Engine\Drivers\Contracts\Driver> $driver)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> usingImages(list<string> $digests)
 * @method static \App\Engine\Domains\ModelQuery<static> usingProof(string $proof)
 *
 * @mixin \Eloquent
 */
#[Table('agent_sessions')]
final class AgentSession extends RootModel
{
    use BelongsToOneActor;
    use UsesProgramImage;

    /**
     * @column program_image \PhpOption\Option<\App\Engine\Drivers\Data\ProgramImageData>
     * @column driver class-string<\App\Engine\Drivers\Contracts\Driver>
     *
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'program_image' => OptionCast::class.':'.ProgramImageData::class,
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
     * The actor's session on the driver with the provider session and image receipt the last run reported, its version
     * one up from the one it replaces.
     *
     * @param  Actor  $actor
     * @param  Option<self>  $existing  the session the actor had on the driver, locked
     * @param  RecordAgentSession  $data
     * @return self
     */
    public static function record(Actor $actor, Option $existing, RecordAgentSession $data): self
    {
        $session = $existing->getOrCall(static fn (): self => new self());
        $version = $existing->map(static fn (self $kept): int => $kept->version + 1)->getOrElse(1);

        $session->fillFromData($data);

        $session->actor_id = $actor->getKey();
        $session->version = $version;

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
