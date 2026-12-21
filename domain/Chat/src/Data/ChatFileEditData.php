<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Data\FileChangeEntryData;
use App\Engine\Sessions\Resources\DriverRunFileChangeResource;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One recorded change to a file, keyed by its id.
 */
#[TypeScript]
final class ChatFileEditData extends JournalData
{
    /**
     * @param  string  $key
     * @param  list<FileChangeEntryData>  $entries
     */
    public function __construct(
        public readonly string $key,
        #[DataCollectionOf(FileChangeEntryData::class)]
        public readonly array $entries,
    ) {}

    /**
     * The edit a recorded file change shows as.
     *
     * @param  DriverRunFileChangeResource  $change
     * @return self
     */
    public static function fromDriverRunFileChangeResource(DriverRunFileChangeResource $change): self
    {
        return new self($change->id, $change->entries);
    }
}
