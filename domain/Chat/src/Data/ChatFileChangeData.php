<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Data\FileChangeEntryData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Resources\DriverRunFileChangeResource;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What changed in a file, as a chat shows it: its path in the project, the copy of the project it stands in, how many
 * lines came and went, and the lines.
 */
#[TypeScript]
final class ChatFileChangeData extends JournalData
{
    /**
     * A file in a copy of the project that git keeps in a hidden folder of it, such as .claude/worktrees/menus.
     */
    private const string COPY_PATTERN = '#\A(?:.*/)?\.[^/]+/worktrees/(?<copy>[^/]+)/(?<path>.+)\z#';

    /**
     * @param  string  $path
     * @param  Option<string>  $copy  none for a file of the project itself
     * @param  int  $added
     * @param  int  $removed
     * @param  list<FileChangeEntryData>  $entries
     */
    public function __construct(
        public readonly string $path,
        public readonly Option $copy,
        public readonly int $added,
        public readonly int $removed,
        #[DataCollectionOf(FileChangeEntryData::class)]
        public readonly array $entries,
    ) {}

    /**
     * The recorded change.
     */
    public static function fromDriverRunFileChangeResource(DriverRunFileChangeResource $change): self
    {
        $isInCopy = preg_match(self::COPY_PATTERN, $change->path, $found) === 1;

        return new self(
            $isInCopy ? $found['path'] : $change->path,
            $isInCopy ? new Some($found['copy']) : new None(),
            $change->added,
            $change->removed,
            $change->entries,
        );
    }
}
