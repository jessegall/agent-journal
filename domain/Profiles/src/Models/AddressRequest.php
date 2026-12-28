<?php

declare(strict_types=1);

namespace Domain\Profiles\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\JournalOwners;
use App\Engine\Data\DataCollection;
use App\Engine\Domains\RootModel;
use App\Engine\Records\Attributes\ReloadSignal;
use Domain\Profiles\Data\ProfileAccessData;
use Domain\Profiles\Data\ProfileAddressData;
use Domain\Profiles\Data\RequestAddressesData;
use Domain\Profiles\Enums\AddressRequestStatus;
use Domain\Profiles\Events\AddressesRequested;
use Domain\Profiles\Events\AddressRequestDecided;
use Domain\Profiles\Events\AddressRequestEvent;
use Domain\Profiles\Exceptions\AddressRequestRefused;
use Domain\Profiles\Models\Concerns\Api\AddressRequestRelationApi;
use Domain\Profiles\Resources\AddressRequestResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * Addresses an agent requested for a profile, which stay closed until a user who manages the profile allows them.
 *
 * @property string $id
 * @property string $profile_id
 * @property string $actor_id
 * @property list<string> $joined_actor_ids
 * @property DataCollection<int, ProfileAddressData> $addresses
 * @property string $reason
 * @property AddressRequestStatus $status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Profile $profile
 *
 * @method static \App\Engine\Domains\ModelQuery<static> decidableBy(\App\Engine\Actors\Contracts\Actor $user, list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> oldestFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> waiting()
 *
 * @mixin \Eloquent
 */
#[Table('profile_address_requests')]
#[ReloadSignal(AddressRequestEvent::class)]
final class AddressRequest extends RootModel
{
    use AddressRequestRelationApi;
    use BelongsToOneActor;

    /**
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => AddressRequestStatus::Waiting,
        'joined_actor_ids' => '[]',
    ];

    /**
     * @column joined_actor_ids list<string>
     *
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'status' => AddressRequestStatus::class,
            'addresses' => DataCollection::asCast(ProfileAddressData::class),
            'joined_actor_ids' => 'array',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Made only by its profile.
     */
    public static function create(Profile $profile, Actor $actor, RequestAddressesData $data): self
    {
        $request = new self();

        $request->setProfile($profile);
        $request->setActor($actor);

        $request->fillFromData($data);

        $request->save();

        $request->raise(new AddressesRequested($request->id, $request->actor_id));

        return $request;
    }

    // ----------[ Mutations ]----------

    /**
     * Adds an agent that requests the same addresses; nothing for one that did already.
     */
    public function addActor(Actor $actor): void
    {
        $actorId = $actor->actorId();

        if (in_array($actorId, $this->requesterActorIds(), true)) {
            return;
        }

        $this->joined_actor_ids = [...$this->joined_actor_ids, $actorId];

        $this->save();

        $this->raise(new AddressesRequested($this->id, $actorId));
    }

    /**
     * Opens the addresses for the profile; refused for anyone but a user who manages it, and once it is decided.
     */
    public function allow(Actor $actor): void
    {
        $this->assertDecidableBy($actor);

        // The profile is read again, so a change of its access since the request was read is not lost.
        Profile::findReachable([$this->profile_id])->sole()->openAddresses($this->addresses->items());

        $this->end(AddressRequestStatus::Allowed);
    }

    /**
     * Keeps the addresses closed; refused as allowing them is.
     */
    public function deny(Actor $actor): void
    {
        $this->assertDecidableBy($actor);

        $this->end(AddressRequestStatus::Refused);
    }

    /**
     * Ends the request as allowed when a user opened all its addresses by hand; nothing while one is still closed.
     */
    public function endWhenOpen(ProfileAccessData $access): void
    {
        if (ProfileAddressData::without($this->addresses->items(), $access->addresses) === []) {
            $this->end(AddressRequestStatus::Allowed);
        }
    }

    // ----------[ Relations ]----------

    /**
     * The profile the addresses are requested for.
     *
     * @return BelongsTo<Profile, $this>
     */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the actor can allow or deny the request now.
     */
    public function isDecidableBy(Actor $actor): bool
    {
        return $this->status->is(AddressRequestStatus::Waiting) && $this->profile->isManagedBy($actor);
    }

    // ----------[ Getters ]----------

    /**
     * The actors of every agent that requested the addresses.
     *
     * @return list<string>
     */
    public function requesterActorIds(): array
    {
        return [$this->actor_id, ...$this->joined_actor_ids];
    }

    /**
     * Each address with its port, such as 203.0.113.7:22.
     *
     * @return list<string>
     */
    public function addressLabels(): array
    {
        return ProfileAddressData::labelsOf($this->addresses->items());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): AddressRequestResource
    {
        return AddressRequestResource::from($this);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a request that was decided already, and anyone but a user who manages the profile.
     */
    private function assertDecidableBy(Actor $actor): void
    {
        if (! $this->profile->isManagedBy($actor)) {
            throw AddressRequestRefused::ofOwner();
        }

        if ($this->status->isNot(AddressRequestStatus::Waiting)) {
            throw AddressRequestRefused::decided();
        }
    }

    // ----------[ Internals ]----------

    /**
     * Gives the waiting request its outcome.
     */
    private function end(AddressRequestStatus $outcome): void
    {
        $this->status = $outcome;

        $this->save();

        $this->raise(new AddressRequestDecided($this->id, $this->requesterActorIds()));
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the query to the requests a user still has to decide.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function waiting(Builder $query): void
    {
        $query->where('status', AddressRequestStatus::Waiting);
    }

    /**
     * Keeps the requests about a profile the user manages: its own, one of its agents, and every one for an owner of the
     * journal.
     *
     * @param  Builder<self>  $query
     * @param  Actor  $user
     * @param  list<string>  $actorIds  the user with its agents
     */
    #[Scope]
    protected function decidableBy(Builder $query, Actor $user, array $actorIds): void
    {
        if (app(JournalOwners::class)->includes($user)) {
            return;
        }

        $query->whereHas('profile', static fn (Builder $profiles) => $profiles->forActorIds($actorIds));
    }

    /**
     * The requests in the order they were made.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function oldestFirst(Builder $query): void
    {
        $query->orderBy('id');
    }
}
