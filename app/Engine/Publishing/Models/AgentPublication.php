<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Publishing\Data\ComparePublicationData;
use App\Engine\Publishing\Data\CreatePublicationVersionData;
use App\Engine\Publishing\Data\PublishedFileData;
use App\Engine\Publishing\Data\UpdateAgentPublicationData;
use App\Engine\Publishing\Dto\PublicationDelivery;
use App\Engine\Publishing\Dto\PublicationSnapshot;
use App\Engine\Publishing\Enums\PublicationMode;
use App\Engine\Publishing\Events\AgentPublicationVersionSelected;
use App\Engine\Publishing\Events\PublicationCompared;
use App\Engine\Publishing\Events\PublicationDeliveryFailed;
use App\Engine\Publishing\Events\PublicationDeliveryRequested;
use App\Engine\Publishing\Events\PublicationStandingChanged;
use App\Engine\Publishing\Models\Concerns\Api\AgentPublicationRelationApi;
use App\Engine\Publishing\Resources\AgentPublicationResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Override;

/**
 * The files the journal gives one agent, as a list of versions, the newest last.
 *
 * @property string $id
 * @property string $actor_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property ClearableOption<string> $selected_digest
 * @property int $requested_number
 * @property ClearableOption<string> $delivery_failure
 * @property ClearableOption<string> $current_digest
 * @property-read Collection<int, PublicationVersion> $newestVersion
 * @property-read int|null $newest_version_count
 *
 * @method static \App\Engine\Domains\ModelQuery<static> amongActors(\App\Engine\Options\Option<list<string>> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> behind()
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> forActors(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> holdingFile(string $destination)
 * @method static \App\Engine\Domains\ModelQuery<static> inUse()
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> withoutActorsOf(\Illuminate\Database\Eloquent\Builder<covariant \Illuminate\Database\Eloquent\Model> $actorIds)
 *
 * @mixin \Eloquent
 */
#[Table('agent_publications')]
final class AgentPublication extends RootModel
{
    use AgentPublicationRelationApi;
    use BelongsToOneActor;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = ['requested_number' => 0];

    /**
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'delivery_failure' => ClearableOption::class,
            'selected_digest' => ClearableOption::class,
            'current_digest' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The actor's publication; made the first time the actor needs one.
     */
    public static function create(Actor $actor): self
    {
        $publication = new self();

        $publication->setActor($actor);

        $publication->save();

        return $publication;
    }

    // ----------[ Mutations ]----------

    /**
     * Puts in use the version that holds exactly these files, the one there is or else the next, for the delivery
     * requested last; a delivery requested before it changes nothing.
     */
    public function createVersion(PublicationDelivery $delivery, CreatePublicationVersionData $data): void
    {
        $wasBehind = $this->isBehind();

        $isOlderDelivery = $delivery->requestNumber !== $this->requested_number;

        if ($isOlderDelivery) {
            return;
        }

        $digest = $data->digest();
        $existing = $this->firstVersionOfDigest($digest);
        $version = $existing->getOrCall(fn (): PublicationVersion => $this->createNewestVersion($data));

        $this->selected_digest = $version->digest;

        $this->delivery_failure->clear();

        // A version published by itself leaves out what waits for review, so only one by hand is all there is.
        if ($delivery->mode->is(PublicationMode::ByHand)) {
            $this->current_digest = $version->digest;
        }

        $this->save();

        $this->raise(new AgentPublicationVersionSelected($this->actor_id, $version->number));
        $this->raiseStandingAfter($wasBehind);
    }

    /**
     * Keeps the digest of the files the agent would get now; raises the event when it differs from the one kept before.
     */
    public function compareWith(ComparePublicationData $data): void
    {
        $isSame = $this->current_digest->isSameAs(Option::fromValue($data->currentDigest));

        if ($isSame) {
            return;
        }

        $wasBehind = $this->isBehind();

        $this->fillFromData($data);

        $this->save();

        $this->raise(new PublicationCompared($this->actor_id, $this->isBehind()));
        $this->raiseStandingAfter($wasBehind);
    }

    /**
     * Requests the next delivery of the agent's files; a delivery requested before can no longer put its version in use.
     */
    public function requestDelivery(): void
    {
        $this->requested_number++;

        $this->save();

        $this->raise(new PublicationDeliveryRequested($this->actor_id, $this->requested_number));
    }

    /**
     * Records why the delivery failed, when it is the one requested last; the version in use stays.
     */
    public function updateWith(UpdateAgentPublicationData $data): void
    {
        $isOlderDelivery = $data->requestNumber !== $this->requested_number;

        if ($isOlderDelivery) {
            return;
        }

        $this->delivery_failure = $data->deliveryFailure;

        $this->save();

        $this->raise(new PublicationDeliveryFailed($this->actor_id, $data->requestNumber));
    }

    /**
     * Raises that the agent fell behind or caught up, when it did.
     */
    private function raiseStandingAfter(bool $wasBehind): void
    {
        if ($this->isBehind() !== $wasBehind) {
            $this->raise(new PublicationStandingChanged($this->actor_id, $this->isBehind()));
        }
    }

    // ----------[ Relations ]----------

    /**
     * The versions, the newest first.
     *
     * @return HasMany<PublicationVersion, $this>
     */
    public function newestVersion(): HasMany
    {
        return $this->hasMany(PublicationVersion::class, 'publication_id')->latest('number');
    }

    /**
     * The version that holds the files of the digest; none before such a version was made.
     *
     * @param  string  $digest
     * @return HasMany<PublicationVersion, $this>
     */
    public function versionOfDigest(string $digest): HasMany
    {
        return $this->hasMany(PublicationVersion::class, 'publication_id')->withDigest($digest);
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the agent has a version of its files in use.
     */
    public function hasVersionInUse(): bool
    {
        return $this->selected_digest->isDefined();
    }

    /**
     * Whether the version in use holds exactly the files of the digest.
     */
    public function isUsing(string $digest): bool
    {
        return $this->selected_digest->isSameAs(new Some($digest));
    }

    /**
     * Whether a publish would give the agent other files than the version it has in use.
     */
    public function isBehind(): bool
    {
        return $this->current_digest->isDefined() && ! $this->current_digest->isSameAs($this->selected_digest);
    }

    // ----------[ Getters ]----------

    /**
     * The files of the version in use; none before the first delivery.
     *
     * @return list<PublishedFileData>
     */
    public function filesInUse(): array
    {
        return $this->filesOfVersionInUse()->getOrElse([]);
    }

    /**
     * The files of the version in use, read once; none before the first delivery.
     *
     * @return Option<list<PublishedFileData>>
     */
    public function filesOfVersionInUse(): Option
    {
        return $this->versionInUse()->map(self::filesOf(...));
    }

    /**
     * The selected version and its files; none before the first delivery.
     *
     * @return Option<PublicationSnapshot>
     */
    public function snapshotInUse(): Option
    {
        return $this->versionInUse()->map(fn (
            PublicationVersion $version,
        ): PublicationSnapshot => new PublicationSnapshot(
            $this->actor_id,
            $version->digest,
            self::filesOf($version),
        ));
    }

    /**
     * The number of the version in use; none before the first delivery.
     *
     * @return Option<int>
     */
    public function numberInUse(): Option
    {
        return $this->versionInUse()->map(self::numberOf(...));
    }

    /**
     * The number of a newer version than the one in use, which the agent reads once its files are published; none when
     * the version in use is the newest.
     *
     * @param  Option<int>  $numberInUse  What numberInUse() gave, so the version in use is read once.
     * @return Option<int>
     */
    public function waitingNumber(Option $numberInUse = new None()): Option
    {
        $inUse = $numberInUse->getOrElse(0);

        $newest = $this->firstNewestVersion()->map(self::numberOf(...));

        return $newest->filter(static fn (int $number): bool => $number > $inUse);
    }

    /**
     * The digest of the version in use; none before the first delivery.
     *
     * @return Option<string>
     */
    public function selectedDigest(): Option
    {
        return $this->selected_digest;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): AgentPublicationResource
    {
        return AgentPublicationResource::from($this);
    }

    // ----------[ Internals ]----------

    /**
     * The version the selected digest names; none before the first delivery.
     *
     * @return Option<PublicationVersion>
     */
    private function versionInUse(): Option
    {
        return $this->selected_digest->flatMap($this->firstVersionOfDigest(...));
    }

    /**
     * The version's number.
     */
    private static function numberOf(PublicationVersion $version): int
    {
        return $version->number;
    }

    /**
     * The files the version holds.
     *
     * @param  PublicationVersion  $version
     * @return list<PublishedFileData>
     */
    private static function filesOf(PublicationVersion $version): array
    {
        return $version->files->items();
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the publications to those whose agent would get other files than it has in use, or whose last delivery
     * failed.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function behind(Builder $query): void
    {
        $query->where(static function (Builder $publications): void {
            $publications->whereColumn('current_digest', '!=', 'selected_digest')->orWhereNotNull('delivery_failure');
        });
    }

    /**
     * Limits the publications to the actor's.
     *
     * @param  Builder<self>  $query
     * @param  string  $actorId
     * @return void
     */
    #[Scope]
    protected function forActor(Builder $query, string $actorId): void
    {
        $query->where('actor_id', $actorId);
    }

    /**
     * Limits the publications to those with a version in use.
     *
     * @param  Builder<self>  $query
     * @return void
     */
    #[Scope]
    protected function inUse(Builder $query): void
    {
        $query->whereNotNull('selected_digest');
    }

    /**
     * Limits the publications to those whose version in use holds a file at the destination.
     *
     * @param  Builder<self>  $query
     * @param  string  $destination
     * @return void
     */
    #[Scope]
    protected function holdingFile(Builder $query, string $destination): void
    {
        $query->whereHas('newestVersion', static function (Builder $versions) use ($destination): void {
            $versions->whereColumn('publication_versions.digest', 'agent_publications.selected_digest')
                ->whereJsonContains('files', [['destination' => $destination]]);
        });
    }

    /**
     * Limits the publications to those of the actors.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $actorIds
     * @return void
     */
    #[Scope]
    protected function forActors(Builder $query, array $actorIds): void
    {
        $query->whereIn('actor_id', $actorIds);
    }

    /**
     * Leaves out the publications of the actors the query gives.
     *
     * @param  Builder<self>  $query
     * @param  Builder<covariant Model>  $actorIds
     * @return void
     */
    #[Scope]
    protected function withoutActorsOf(Builder $query, Builder $actorIds): void
    {
        $query->whereNotIn('actor_id', $actorIds);
    }

    /**
     * Limits the publications to those of the given agents, or leaves every agent's when none are given.
     *
     * @param  Builder<self>  $query
     * @param  Option<list<string>>  $actorIds
     * @return void
     */
    #[Scope]
    protected function amongActors(Builder $query, Option $actorIds = new None()): void
    {
        foreach ($actorIds as $ids) {
            $query->whereIn('actor_id', $ids);
        }
    }
}
