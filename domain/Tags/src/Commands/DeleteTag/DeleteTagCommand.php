<?php

declare(strict_types=1);

namespace Domain\Tags\Commands\DeleteTag;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageAccess;
use App\Engine\Bus\Enums\PageOutcome;
use Domain\Tags\Commands\TagCommand;
use Domain\Tags\Models\Tag;

/**
 * Deletes a tag. The records that had it stay.
 *
 * @extends TagCommand<null>
 */
#[PageCommand(PageAccess::Everyone, PageOutcome::List)]
final readonly class DeleteTagCommand extends TagCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Tag::class)]
        public string $tagId,
    ) {}
}
