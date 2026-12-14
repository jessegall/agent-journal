<?php

declare(strict_types=1);

namespace Domain\Projects\Resources;

use App\Casts\OptionCast;
use App\Engine\Data\JournalResource;
use Domain\Projects\Enums\ProjectLinkStatus;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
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
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $folder,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $remote,
    ) {}
}
