<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Data\FileChangeEntryData;
use App\Engine\Sessions\Resources\DriverRunFileChangeResource;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What changed in a file, as a chat shows it: its path, how many lines came and went, and the lines.
 */
#[TypeScript]
final class ChatFileChangeData extends JournalData
{
    /**
     * @param  string  $path
     * @param  int  $added
     * @param  int  $removed
     * @param  list<FileChangeEntryData>  $entries
     */
    public function __construct(
        public readonly string $path,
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
        return new self($change->path, $change->added, $change->removed, $change->entries);
    }
}
