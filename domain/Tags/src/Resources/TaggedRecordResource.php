<?php

declare(strict_types=1);

namespace Domain\Tags\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Tags\Models\Tag;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * One record that has a tag, as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class TaggedRecordResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $tagId
     * @param  string  $actorId
     * @param  string  $recordId
     * @param  string  $recordType
     * @param  Carbon  $createdAt
     * @param  Option<TagResource>  $root
     */
    public function __construct(
        public readonly string $id,
        public readonly string $tagId,
        public readonly string $actorId,
        public readonly string $recordId,
        public readonly string $recordType,
        public readonly Carbon $createdAt,
        #[RelatedResourceOf(Tag::class)]
        public readonly Option $root,
    ) {}
}
