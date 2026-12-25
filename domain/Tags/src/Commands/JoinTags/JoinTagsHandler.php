<?php

declare(strict_types=1);

namespace Domain\Tags\Commands\JoinTags;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Tags\Data\JoinTagsData;
use Domain\Tags\Exceptions\TagRefused;
use Domain\Tags\Models\Tag;

#[Handles(JoinTagsCommand::class)]
final readonly class JoinTagsHandler extends CommandHandler
{
    /**
     * Moves the records of the tag to the one it is joined into, and gives that one back.
     */
    public function handle(JoinTagsCommand $command, Tag $tag, Actor $actor, JoinTagsData $data): Tag
    {
        $kept = Tag::query()->shownTo($actor)->whereKey($data->into)->whereKeyNot($command->tagId)->option()
            ->getOrThrow(TagRefused::gone());

        $kept->joinWith($tag);

        return $kept;
    }
}
