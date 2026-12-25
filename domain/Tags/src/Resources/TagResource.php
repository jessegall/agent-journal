<?php

declare(strict_types=1);

namespace Domain\Tags\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Http\Pages\Contracts\CreatedAddress;
use Domain\Tags\Models\TaggedRecord;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Override;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A tag as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class TagResource extends JournalResource implements CreatedAddress
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  string  $name
     * @param  string  $key
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Collection<int, TaggedRecordResource>  $taggedRecords
     */
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly string $name,
        public readonly string $key,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        #[RelatedResourceOf(TaggedRecord::class)]
        #[DataCollectionOf(TaggedRecordResource::class)]
        public readonly Collection $taggedRecords,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function createdAddress(): string
    {
        return route('tags.show', $this->id);
    }
}
