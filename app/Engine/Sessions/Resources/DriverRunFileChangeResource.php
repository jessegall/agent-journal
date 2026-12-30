<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Drivers\Data\FileChangeEntryData;
use App\Engine\Drivers\Enums\FileChangeType;
use App\Engine\Options\Option;
use App\Engine\Sessions\Enums\GitMoveType;
use App\Engine\Sessions\Models\DriverRun;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A file a driver run changed, as it is read back: its path, the path it moved from, what happened to it, its counts and
 * its changed lines.
 */
#[TypeScript]
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class DriverRunFileChangeResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $driverRunId
     * @param  string  $path
     * @param  Option<string>  $movedFrom
     * @param  FileChangeType  $type
     * @param  int  $added
     * @param  int  $removed
     * @param  list<FileChangeEntryData>  $entries
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<string>  $nativeKey
     * @param  Option<string>  $callPathKey
     * @param  Option<GitMoveType>  $gitMoveType
     * @param  Option<string>  $gitMoveCall
     * @param  Option<DriverRunResource>  $root
     */
    public function __construct(
        public readonly string $id,
        public readonly string $driverRunId,
        public readonly string $path,
        public readonly Option $movedFrom,
        public readonly FileChangeType $type,
        public readonly int $added,
        public readonly int $removed,
        #[DataCollectionOf(FileChangeEntryData::class)]
        public readonly array $entries,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly Option $nativeKey,
        public readonly Option $callPathKey,
        public readonly Option $gitMoveType,
        public readonly Option $gitMoveCall,
        #[RelatedResourceOf(DriverRun::class)]
        public readonly Option $root,
    ) {}

    /**
     * The change with its file named by that path.
     */
    public function withPath(string $path): self
    {
        return clone ($this, ['path' => $path]);
    }
}
