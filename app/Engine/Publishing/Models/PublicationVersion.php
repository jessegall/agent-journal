<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Models;

use App\Engine\Data\DataCollection;
use App\Engine\Domains\Attributes\SequenceNumber;
use App\Engine\Domains\ChildModel;
use App\Engine\Publishing\Data\CreatePublicationVersionData;
use App\Engine\Publishing\Data\PublishedFileData;
use App\Engine\Publishing\Events\PublicationVersionCreated;
use App\Engine\Publishing\Models\Concerns\Api\PublicationVersionRelationApi;
use App\Engine\Publishing\Resources\PublicationVersionResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * One complete version of the files an agent gets: its number among the agent's versions, the digest of its file list and
 * each file's destination, digest and size.
 *
 * @property string $id
 * @property string $publication_id
 * @property int $number
 * @property string $digest
 * @property \App\Engine\Data\DataCollection<int, \App\Engine\Publishing\Data\PublishedFileData> $files
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read \App\Engine\Publishing\Models\AgentPublication $root
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> withDigest(string $digest)
 * @mixin \Eloquent
 */
#[SequenceNumber('number')]
#[Table('publication_versions')]
final class PublicationVersion extends ChildModel
{
    use PublicationVersionRelationApi;

    /**
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return ['files' => DataCollection::asCast(PublishedFileData::class)];
    }

    // ----------[ Constructors ]----------

    /**
     * Made only by its publication, numbered after the versions it has; raises that it was created.
     */
    public static function create(AgentPublication $publication, CreatePublicationVersionData $data): self
    {
        $version = new self();

        $version->setAgentPublication($publication);

        $version->fillFromData($data);

        $version->digest = $data->digest();

        $version->save();

        $version->raise(new PublicationVersionCreated($publication->actor_id, $version->number));

        return $version;
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<AgentPublication, $this>
     */
    #[Override]
    public function root(): BelongsTo
    {
        return $this->belongsTo(AgentPublication::class, 'publication_id');
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): PublicationVersionResource
    {
        return PublicationVersionResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the records to those with the digest.
     *
     * @param  Builder<self>  $query
     * @param  string  $digest
     */
    #[Scope]
    protected function withDigest(Builder $query, string $digest): void
    {
        $query->where('digest', $digest);
    }
}
