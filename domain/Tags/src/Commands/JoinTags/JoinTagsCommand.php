<?php

declare(strict_types=1);

namespace Domain\Tags\Commands\JoinTags;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageOutcome;
use Domain\Tags\Commands\TagCommand;
use Domain\Tags\Data\JoinTagsData;
use Domain\Tags\Models\Tag;
use Domain\Tags\Resources\TagResource;

/**
 * Moves the records of a tag to another one, after which the first is gone.
 *
 * @extends TagCommand<TagResource>
 */
#[PageCommand(outcome: PageOutcome::Record)]
#[Policy(Tag::class, Authorize::Update)]
final readonly class JoinTagsCommand extends TagCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Tag::class)]
        public string $tagId,
        public JoinTagsData $data,
    ) {}
}
