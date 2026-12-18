<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use App\Engine\Publishing\Data\PublishedFileData;
use App\Engine\Publishing\Models\AgentPublication;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * One version of the files an agent gets: its number and the digest of its file list.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class PublicationVersionResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $publicationId
     * @param  int  $number
     * @param  string  $digest
     * @param  list<PublishedFileData>  $files
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<AgentPublicationResource>  $root
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $publicationId,
        public readonly int $number,
        public readonly string $digest,
        #[DataCollectionOf(PublishedFileData::class)]
        public readonly array $files,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        #[RelatedResourceOf(AgentPublication::class)]
        public readonly Option $root,
    ) {}
}
