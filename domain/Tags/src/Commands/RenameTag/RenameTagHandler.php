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
     * Renames the tag. One the actor does not find that has the name is joined into it.
     */
    public function handle(RenameTagCommand $command, Tag $tag, Actor $actor, CreateTagData $data): Tag
    {
        $namesakes = Tag::query()->named($data->name)->whereKeyNot($command->tagId)->hiddenFrom($actor)->get();

        foreach ($namesakes as $namesake) {
            $tag->joinWith($namesake);
        }

        $tag->rename($data);

        return $tag;
    }
}
