<?php

declare(strict_types=1);

namespace Domain\Tags\Commands\UntagRecords;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageAccess;
use Domain\Tags\Commands\TagCommand;
use Domain\Tags\Data\UntagRecordsData;
use Domain\Tags\Models\Tag;
use Domain\Tags\Resources\TagResource;

/**
 * Takes a tag off records.
 *
 * @extends TagCommand<TagResource>
 */
#[PageCommand(PageAccess::Everyone)]
final readonly class UntagRecordsCommand extends TagCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Tag::class)]
        public string $tagId,
        public UntagRecordsData $data,
    ) {}
}
