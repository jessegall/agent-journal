<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Drivers\Data\FileChangeData;
use App\Engine\Drivers\Data\FileChangeEntryData;
use App\Engine\Drivers\Enums\FileChangeType;
use App\Engine\Sessions\Enums\GitMoveType;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * A file a run changed, as its file watcher reported it, with the native child that changed it.
 */
final class CreateDriverRunFileChangeData extends JournalDto
{
    /**
     * @param  string  $path
     * @param  Option<string>  $movedFrom  the path the file moved from; none for a file that did not move
     * @param  FileChangeType  $type
     * @param  int  $added
     * @param  int  $removed
     * @param  list<FileChangeEntryData>  $entries
     * @param  Option<string>  $nativeKey  the key of the native child; none for the agent itself, or when unknown
     * @param  Option<GitMoveType>  $gitMoveType  the Git command that brought the change in; none for the agent's own
     * @param  Option<string>  $gitMoveCall  the driver's id of the call that ran it
     */
    public function __construct(
        public readonly string $path,
        public readonly Option $movedFrom,
        public readonly FileChangeType $type,
        public readonly int $added,
        public readonly int $removed,
        public readonly array $entries,
        public readonly Option $nativeKey,
        public readonly Option $gitMoveType,
        public readonly Option $gitMoveCall,
    ) {}

    /**
     * The change of the file watcher, made by the native child.
     *
     * @param  FileChangeData  $change
     * @param  Option<string>  $nativeKey
     * @param  Option<GitMove>  $gitMove
     * @return self
     */
    public static function of(
        FileChangeData $change,
        Option $nativeKey = new None(),
        Option $gitMove = new None(),
    ): self {
        return new self(
            $change->path,
            $change->movedFromPath(),
            $change->type,
            $change->added,
            $change->removed,
            $change->entries,
            $nativeKey,
            $gitMove->map(static fn (GitMove $move): GitMoveType => $move->type),
            $gitMove->map(static fn (GitMove $move): string => $move->call),
        );
    }
}
