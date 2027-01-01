<?php

declare(strict_types=1);

namespace Domain\Projects\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Projects\Enums\ProjectLinkStatus;
use Domain\Projects\Models\Project;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A project's link to a folder of the user's machine as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class ProjectLinkResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $projectId
     * @param  Option<string>  $linkedById
     * @param  ProjectLinkStatus  $status
     * @param  Option<string>  $codeDigest
     * @param  Carbon  $codeExpiresAt
     * @param  Option<string>  $folder
     * @param  Option<string>  $remote
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<string>  $keyDigest
     * @param  Option<string>  $keyIssuedAt
     * @param  Option<string>  $machine
     * @param  bool  $keepsFiles
     * @param  Option<string>  $agentsKeyDigest
     * @param  Option<string>  $agentsKeyIssuedAt
     * @param  Option<string>  $programsMissingAt
     * @param  Option<string>  $machineMark
     * @param  Option<ProjectResource>  $root
     */
    public function __construct(
        public readonly string $id,
        public readonly string $projectId,
        public readonly Option $linkedById,
        public readonly ProjectLinkStatus $status,
        public readonly Option $codeDigest,
        public readonly Carbon $codeExpiresAt,
        public readonly Option $folder,
        public readonly Option $remote,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly Option $keyDigest,
        public readonly Option $keyIssuedAt,
        public readonly Option $machine,
        public readonly bool $keepsFiles,
        public readonly Option $agentsKeyDigest,
        public readonly Option $agentsKeyIssuedAt,
        public readonly Option $programsMissingAt,
        #[Hidden]
        public readonly Option $machineMark,
        #[RelatedResourceOf(Project::class)]
        public readonly Option $root,
    ) {}
}
