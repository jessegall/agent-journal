<?php

declare(strict_types=1);

namespace Domain\Tags\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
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
     * @param  string  $recordType
     * @param  string  $recordId
     * @param  Carbon  $createdAt
     */
    public function __construct(
        public readonly string $id,
        public readonly string $tagId,
        public readonly string $actorId,
        public readonly string $recordType,
        public readonly string $recordId,
        public readonly Carbon $createdAt,
    ) {}
}
