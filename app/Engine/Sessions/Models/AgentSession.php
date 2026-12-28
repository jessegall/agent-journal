<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Casts\DriverCast;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Data\DriverImageData;
use App\Engine\Drivers\Exceptions\DriverStartRefused;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\Some;
use App\Engine\Sessions\Data\SessionVersionData;
use App\Engine\Sessions\Dto\AgentActivity;
use App\Engine\Sessions\Dto\RecordAgentSessionData;
use App\Engine\Sessions\Events\AgentSessionForgotten;
use App\Engine\Sessions\Events\AgentSessionLost;
use App\Engine\Sessions\Resources\AgentSessionResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Override;

/**
 * An actor's session with one provider driver, stored so the next message resumes it.
 *
 * @property string $id
 * @property string $actor_id
 * @property class-string<Driver> $driver
 * @property string $provider_session_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property ClearableOption<DriverImageData> $driver_image
 * @property int $version
 * @property ClearableOption<string> $account_id
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> lastUsedFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> onDriver(class-string<\App\Engine\Drivers\Contracts\Driver> $driver)
 * @method static \App\Engine\Domains\ModelQuery<static> onExtendedImage()
 * @method static \App\Engine\Domains\ModelQuery<static> onImages(list<string> $digests)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('agent_sessions')]
final class AgentSession extends RootModel
{
    use BelongsToOneActor;

    /**
     * Keeps whether a message came before or after the last turn within one second.
     */
    protected $dateFormat = 'Y-m-d H:i:s.u';

    /**
     * @column driver_image \App\Engine\Options\ClearableOption<\App\Engine\Drivers\Data\DriverImageData>
     * @column driver class-string<\App\Engine\Drivers\Contracts\Driver>
     *
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'driver_image' => ClearableOption::asCast(DriverImageData::class),
            'driver' => DriverCast::class,
            'account_id' => ClearableOption::class,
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
        $existing = self::query()->forActor($actor)->onDriver($data->driver)->option();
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
     * @throws DriverStartRefused
     */
    public function forgetFor(Actor $actor, SessionVersionData $data, AgentActivity $activity): void
    {
        $this->assertShownTo($actor, $data);
        $this->assertIdle($activity);

        $this->forget();
    }

    /**
     * Forgets the session, so the agent's next turn on its driver begins a new one.
     */
    public function forget(): void
    {
        $this->delete();

        $this->raise(new AgentSessionForgotten($this->id, $this->actor_id));
    }

    /**
     * Forgets the session, as its conversation is nowhere any more.
     */
    public function lose(): void
    {
        $this->delete();

        $this->raise(new AgentSessionLost($this->id, $this->actor_id));
    }

    /**
     * Keeps that the account has the conversation from now on.
     */
    public function moveTo(Account $account): void
    {
        $this->account_id = new Some($account->id);

        $this->save();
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
     * @throws DriverStartRefused
     */
    private function assertShownTo(Actor $actor, SessionVersionData $data): void
    {
        if ($this->actor_id !== $actor->actorId() || $this->version !== $data->version) {
            throw DriverStartRefused::sessionChanged();
        }
    }

    /**
     * Refuses to forget the session while the agent works.
     *
     * @param  AgentActivity  $activity
     *
     * @throws DriverStartRefused
     */
    private function assertIdle(AgentActivity $activity): void
    {
        if ($activity->isBusy()) {
            throw DriverStartRefused::sessionBusy();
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
     * Limits the sessions to those on an image made from a driver's own, with more tools in it.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function onExtendedImage(Builder $query): void
    {
        $query->whereNotNull('driver_image')->whereNotNull('driver_image->selectionDigest');
    }

    /**
     * Limits sessions to those still using one of these image digests.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $digests
     */
    #[Scope]
    protected function onImages(Builder $query, array $digests): void
    {
        $query->whereIn('driver_image->imageDigest', $digests);
    }
}
