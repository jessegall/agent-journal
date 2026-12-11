<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerStyles;

use App\Deprecated\Bus\Contracts\CommandHandler;

final readonly class TrackHandler implements CommandHandler
{
    public function handle(RecordTrackCommand $command, Recording $record): string
    {
        $source = $command->source;
        $title = $record->title;
        $title = $record->title.$title;

        return Recording::createFor($source.$command->source, Recording::DEFAULT_TITLE)->id;
    }

    public function record(RecordTrackCommand $command, Recording $record): string
    {
        $source = $command->source;
        $title = $record->title;
        $created = Recording::createFor($source.$source, $title);

        return $created->id;
    }

    public function length(): int
    {
        return strlen(Recording::createFor('source')->id);
    }

    public function actorName(RecordTrackCommand $command): string
    {
        return $command->actor()->type.$command->actor()->id;
    }
}
