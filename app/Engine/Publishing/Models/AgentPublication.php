<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Publishing\Data\CreatePublicationVersionData;
use App\Engine\Publishing\Events\PublicationVersionCreated;
use App\Engine\Publishing\Models\Concerns\Api\AgentPublicationRelationApi;
use App\Engine\Publishing\Resources\AgentPublicationResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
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
 * @property-read Collection<int, PublicationVersion> $newestVersion
 * @property-read int|null $newest_version_count
 *
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> ofActor(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('agent_publications')]
final class AgentPublication extends RootModel
{
    use AgentPublicationRelationApi;

    // ----------[ Constructors ]----------

    /**
     * The actor's publication; made the first time the actor needs one.
     */
    public static function create(Actor $actor): self
    {
        $publication = new self();

        $publication->actor_id = $actor->getKey();

        $publication->save();

        return $publication;
    }

    // ----------[ Mutations ]----------

    /**
     * The version that holds exactly these files: the newest when it does, else the next one.
     */
    public function createVersion(CreatePublicationVersionData $data): PublicationVersion
    {
        $digest = $data->digest();
        $newest = $this->firstNewestVersion();

        $unchanged = $newest->filter(static fn (PublicationVersion $version): bool => $version->digest === $digest);

        foreach ($unchanged as $same) {
            return $same;
        }

        $version = $this->createNewestVersion($data);

        $this->raise(new PublicationVersionCreated($this->actor_id, $version->number));

        return $version;
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): AgentPublicationResource
    {
        return AgentPublicationResource::from($this);
    }

    // ----------[ Relations ]----------

    /**
     * The versions, the newest first.
     *
     * @return HasMany<PublicationVersion, $this>
     */
    public function newestVersion(): HasMany
    {
        return $this->hasMany(PublicationVersion::class, 'publication_id')->orderByDesc('number');
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the publications to the actor's.
     *
     * @param  Builder<self>  $query
     * @param  string  $actorId
     * @return void
     */
    #[Scope]
    protected function ofActor(Builder $query, string $actorId): void
    {
        $query->where('actor_id', $actorId);
    }
}
