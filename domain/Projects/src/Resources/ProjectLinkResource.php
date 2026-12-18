<?php

declare(strict_types=1);

namespace Domain\Projects\Resources;

use App\Engine\Data\JournalResource;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Projects\Enums\ProjectLinkStatus;
use Illuminate\Support\Carbon;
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
     * @param  Carbon  $codeExpiresAt
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  bool  $keepsFiles
     * @param  bool  $startsChat
     * @param  Option<string>  $codeDigest
     * @param  Option<string>  $folder
     * @param  Option<string>  $remote
     * @param  Option<string>  $keyDigest
     * @param  Option<string>  $keyIssuedAt
     * @param  Option<string>  $machine
     * @param  Option<ProjectResource>  $root
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $projectId,
        public readonly ProjectLinkStatus $status,
        public readonly Carbon $codeExpiresAt,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly bool $keepsFiles,
        public readonly bool $startsChat,
        public readonly Option $codeDigest = new None(),
        public readonly Option $folder = new None(),
        public readonly Option $remote = new None(),
        public readonly Option $keyDigest = new None(),
        public readonly Option $keyIssuedAt = new None(),
        public readonly Option $machine = new None(),
        public readonly Option $root = new None(),
    ) {}
}
