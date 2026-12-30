<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Enums\GitMoveType;
use App\Engine\Sessions\Resources\DriverRunFileChangeResource;
use App\Http\Menus\Contracts\Contextual;
use App\Http\Menus\Data\MenuReferenceData;
use Illuminate\Support\Collection;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The file edit row with its path, counts, the key and time of its most recent edit, and the Git command that brought
 * it in.
 */
#[TypeScript]
final class ChatEditedFileData extends JournalData implements Contextual
{
    /**
     * A file in a Git worktree inside a hidden folder.
     */
    private const string COPY_PATTERN = '#\A(?:.*/)?\.[^/]+/worktrees/[^/]+/(?<path>.+)\z#';

    /**
     * @param  string  $path
     * @param  string  $displayPath
     * @param  int  $added
     * @param  int  $removed
     * @param  string  $editKey
     * @param  string  $editedAt
     * @param  Option<ChatGitMoveData>  $gitMove
     * @param  Option<MenuReferenceData>  $contextMenu
     */
    public function __construct(
        public readonly string $path,
        public readonly string $displayPath,
        public readonly int $added,
        public readonly int $removed,
        public readonly string $editKey,
        public readonly string $editedAt,
        public readonly Option $gitMove = new None(),
        public readonly Option $contextMenu = new None(),
    ) {}

    /**
     * The changes of one file together.
     *
     * @param  Collection<int, DriverRunFileChangeResource>  $changes
     * @return self
     */
    public static function fromChanges(Collection $changes): self
    {
        $newest = $changes->firstOrFail();
        $isInCopy = preg_match(self::COPY_PATTERN, $newest->path, $found) === 1;
        $displayPath = $isInCopy ? $found['path'] : $newest->path;

        return new self(
            $newest->path,
            $displayPath,
            (int) $changes->sum('added'),
            (int) $changes->sum('removed'),
            $newest->id,
            $newest->createdAt->toIso8601String(),
            self::gitMoveOf($newest),
        );
    }

    /**
     * The Git command that brought the change in; none for one the agent made.
     *
     * @param  DriverRunFileChangeResource  $change
     * @return Option<ChatGitMoveData>
     */
    private static function gitMoveOf(DriverRunFileChangeResource $change): Option
    {
        return $change->gitMoveType->flatMap(self::gitMoveFrom(?, $change));
    }

    /**
     * The file with its menu in the chat.
     */
    public function withContextMenu(MenuReferenceData $menu): self
    {
        return clone ($this, ['contextMenu' => new Some($menu)]);
    }

    /**
     * The move of the type, when the call of the command is known.
     *
     * @param  GitMoveType  $type
     * @param  DriverRunFileChangeResource  $change
     * @return Option<ChatGitMoveData>
     */
    private static function gitMoveFrom(GitMoveType $type, DriverRunFileChangeResource $change): Option
    {
        return $change->gitMoveCall->map(self::gitMoveBy($type, ?));
    }

    /**
     * The move of the type made by the call.
     */
    private static function gitMoveBy(GitMoveType $type, string $call): ChatGitMoveData
    {
        return new ChatGitMoveData($type, $call);
    }
}
