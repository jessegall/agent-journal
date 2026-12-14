<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Models;

use App\Engine\Domains\ChildModel;
use App\Engine\Domains\NumberAllocator;
use App\Engine\Publishing\Data\CreatePublicationVersionData;
use App\Engine\Publishing\Data\PublishedFileData;
use App\Engine\Publishing\Resources\PublicationVersionResource;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;
use Spatie\LaravelData\DataCollection;

/**
 * One complete version of the files an agent gets: its number among the agent's versions, the digest of its file list and
 * each file's destination, digest and size.
 *
 * @property string $id
 * @property string $publication_id
 * @property int $number
 * @property string $digest
 * @property DataCollection<int, PublishedFileData> $files
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read AgentPublication $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('publication_versions')]
final class PublicationVersion extends ChildModel
{
    /**
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'files' => DataCollection::class.':'.PublishedFileData::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Made only by its publication, numbered after the versions it has.
     */
    public static function create(AgentPublication $publication, CreatePublicationVersionData $data): self
    {
        $version = new self();

        $version->fillFromData($data);

        $version->publication_id = $publication->id;
        $version->number = NumberAllocator::nextAmong($publication->newestVersion());
        $version->digest = $data->digest();

        $version->save();

        return $version;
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

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<AgentPublication, $this>
     */
    #[Override]
    public function root(): BelongsTo
    {
        return $this->belongsTo(AgentPublication::class, 'publication_id');
    }
}
