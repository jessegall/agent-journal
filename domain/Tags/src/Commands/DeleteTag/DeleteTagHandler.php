<?php

declare(strict_types=1);

namespace Domain\Tags\Commands\DeleteTag;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Tags\Models\Tag;

#[Handles(DeleteTagCommand::class)]
final readonly class DeleteTagHandler extends CommandHandler
{
    /**
     * Deletes the tag, which takes it off its records.
     */
    public function handle(Tag $tag): void
    {
        $tag->delete();
    }
}
