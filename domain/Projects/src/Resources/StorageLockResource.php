<?php

declare(strict_types=1);

namespace Domain\Projects\Resources;

use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * Who writes in a project's folder now.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class StorageLockResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $projectId
     * @param  string  $storageId
     * @param  string  $actorId
     * @param  string  $holderName
     * @param  string  $location
     * @param  Option<string>  $identity
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $projectId,
        #[Ulid]
        public readonly string $storageId,
        #[Ulid]
        public readonly string $actorId,
        public readonly string $holderName,
        public readonly string $location,
        public readonly Option $identity,
    ) {}
}
