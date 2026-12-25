<?php

declare(strict_types=1);

namespace Domain\Tags\Commands\RenameTag;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Tags\Data\CreateTagData;
use Domain\Tags\Models\Tag;

#[Handles(RenameTagCommand::class)]
final readonly class RenameTagHandler extends CommandHandler
{
    /**
     * Renames the tag.
     */
    public function handle(Tag $tag, Actor $actor, CreateTagData $data): Tag
    {
        $tag->rename($actor, $data);

        return $tag;
    }
}
