<?php

declare(strict_types=1);

namespace Domain\Projects\Resources;

use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Projects\Enums\ProjectLinkStatus;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A project's link to a folder of the user's machine as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class ProjectLinkResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $projectId
     * @param  ProjectLinkStatus  $status
     * @param  Option<string>  $folder
     * @param  Option<string>  $remote
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $projectId,
        public readonly ProjectLinkStatus $status,
        public readonly Option $folder,
        public readonly Option $remote,
    ) {}
}
