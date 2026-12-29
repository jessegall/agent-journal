<?php

declare(strict_types=1);

namespace Domain\Tags\Commands\UntagTypes;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Tags\Models\Tag;
use Illuminate\Database\Eloquent\Builder;

#[Handles(UntagTypesCommand::class)]
final readonly class UntagTypesHandler extends CommandHandler
{
    /**
     * Removes the tags of those records.
     */
    public function handle(UntagTypesCommand $command): void
    {
        $tags = Tag::query()->whereHas(
            'taggedRecords',
            static fn (Builder $rows) => $rows->whereIn('record_type', $command->types),
        );

        foreach ($tags->get() as $tag) {
            $tag->taggedRecords()->whereIn('record_type', $command->types)->delete();
        }
    }
}
