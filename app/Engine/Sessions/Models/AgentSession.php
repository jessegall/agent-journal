<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Drivers\Casts\DriverCast;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Data\ProgramImageData;
use App\Engine\Drivers\Exceptions\ProgramStartRefused;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\Option;
use App\Engine\Sessions\Data\SessionVersionData;
use App\Engine\Sessions\Dto\AgentActivity;
use App\Engine\Sessions\Dto\RecordAgentSessionData;
use App\Engine\Sessions\Events\AgentSessionForgotten;
use App\Engine\Sessions\Models\Concerns\UsesProgramImage;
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
 * @property-read ClearableOption<ProgramImageData> $program_image
 * @property-write ProgramImageData|Option<ProgramImageData> $program_image
 * @property int $version
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> lastUsedFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> onChosenPrograms()
 * @method static \App\Engine\Domains\ModelQuery<static> onDriver(class-string<\App\Engine\Drivers\Contracts\Driver> $driver)
 * @method static \App\Engine\Domains\ModelQuery<static> onImage(string $digest)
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
     * @column program_image \App\Engine\Options\ClearableOption<\App\Engine\Drivers\Data\ProgramImageData>
     * @column driver class-string<\App\Engine\Drivers\Contracts\Driver>
     *
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'program_image' => ClearableOption::asCast(ProgramImageData::class),
            'driver' => DriverCast::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The actor's session on the driver with the provider session and image receipt the last run reported, its version
     * one up from the one it replaces.
     *
     * @param  Actor  $actor
     * @param  RecordAgentSessionData  $data
     * @return self
     */
    public static function record(Actor $actor, RecordAgentSessionData $data): self
    {
        $existing = self::query()->forActor($actor)->onDriver($data->driver)->lockForUpdate()->option();
        $session = $existing->getOrCall(static fn (): self => new self());
        $version = $existing->map(static fn (self $kept): int => $kept->version + 1)->getOrElse(1);

        $session->setActor($actor);

        $session->fillFromData($data);

        $session->version = $version;

        $session->setUpdatedAt($session->freshTimestamp());

        $session->save();

        return $session;
    }

    // ----------[ Mutations ]----------

    /**
     * Forgets the session, so the agent's next turn on its driver begins a new one; refused when it is another actor's,
     * changed since it was shown, or while the agent works.
     *
     * @param  Actor  $actor
     * @param  SessionVersionData  $data
     * @param  AgentActivity  $activity
     *
     * @throws ProgramStartRefused
     */
    public function forgetFor(Actor $actor, SessionVersionData $data, AgentActivity $activity): void
    {
        $this->assertShownTo($actor, $data);
        $this->assertIdle($activity);

        $this->delete();

        $this->raise(new AgentSessionForgotten($this->id, $this->actor_id));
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

    // ----------[ Asserts ]----------

    /**
     * Refuses a session of another actor, or one that changed since the version that was shown.
     *
     * @param  Actor  $actor
     * @param  SessionVersionData  $data
     *
     * @throws ProgramStartRefused
     */
    private function assertShownTo(Actor $actor, SessionVersionData $data): void
    {
        if ($this->actor_id !== $actor->getKey() || $this->version !== $data->version) {
            throw ProgramStartRefused::sessionChanged();
        }
    }

    /**
     * Refuses to forget the session while the agent works.
     *
     * @param  AgentActivity  $activity
     *
     * @throws ProgramStartRefused
     */
    private function assertIdle(AgentActivity $activity): void
    {
        if ($activity->isBusy()) {
            throw ProgramStartRefused::sessionBusy();
        }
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

    /**
     * Limits the sessions to those of the actors.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $actorIds
     */
    #[Scope]
    protected function forActorIds(Builder $query, array $actorIds): void
    {
        $query->whereIn('actor_id', $actorIds);
    }

    /**
     * Limits the sessions to those on an image with chosen programs, not on a driver's own image alone.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function onChosenPrograms(Builder $query): void
    {
        $query->whereNotNull('program_image')->whereNotNull('program_image->selectionDigest');
    }

    /**
     * Limits the sessions to those whose image has this digest.
     *
     * @param  Builder<self>  $query
     * @param  string  $digest
     */
    #[Scope]
    protected function onImage(Builder $query, string $digest): void
    {
        $query->where('program_image->imageDigest', $digest);
    }
}
