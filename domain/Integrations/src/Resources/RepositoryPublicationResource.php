<?php

declare(strict_types=1);

namespace Domain\Integrations\Resources;

use App\Casts\OptionCast;
use App\Engine\Data\JournalResource;
use Domain\Integrations\Enums\RepositoryPublicationStatus;
use Domain\Integrations\Enums\RepositoryVisibility;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * The publication of a project to a new repository, as other code reads it.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class RepositoryPublicationResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $accountId
     * @param  string  $projectId
     * @param  string  $name
     * @param  RepositoryVisibility  $visibility
     * @param  RepositoryPublicationStatus  $status
     * @param  Option<string>  $repository
     * @param  string  $note
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $accountId,
        #[Ulid]
        public readonly string $projectId,
        public readonly string $name,
        public readonly RepositoryVisibility $visibility,
        public readonly RepositoryPublicationStatus $status,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $repository,
        public readonly string $note,
    ) {}
}
