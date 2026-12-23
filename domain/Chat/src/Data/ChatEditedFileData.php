<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Resources\DriverRunFileChangeResource;
use App\Http\Menus\Contracts\Contextual;
use App\Http\Menus\Data\MenuReferenceData;
use Illuminate\Support\Collection;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The file edit row with its path, counts, and the key and time of its most recent edit.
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
     * @param  Option<MenuReferenceData>  $contextMenu
     */
    public function __construct(
        public readonly string $path,
        public readonly string $displayPath,
        public readonly int $added,
        public readonly int $removed,
        public readonly string $editKey,
        public readonly string $editedAt,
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
        );
    }

    /**
     * The file with its menu in the chat.
     */
    public function withContextMenu(MenuReferenceData $menu): self
    {
        return clone ($this, ['contextMenu' => new Some($menu)]);
    }
}
