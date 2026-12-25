<?php

declare(strict_types=1);

namespace Domain\Tags\Commands\DeleteTag;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Enums\PageOutcome;
use Domain\Tags\Commands\TagCommand;
use Domain\Tags\Models\Tag;

/**
 * Deletes a tag. The records that had it stay.
 *
 * @extends TagCommand<null>
 */
#[PageCommand(outcome: PageOutcome::List)]
#[Policy(Tag::class, Authorize::Delete)]
final readonly class DeleteTagCommand extends TagCommand
{
    public function __construct(
        #[Target(Tag::class)]
        public string $tagId,
    ) {}
}
