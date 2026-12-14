<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Resources;

use App\Casts\OptionCast;
use App\Engine\Data\JournalResource;
use App\Engine\Drivers\Data\FileChangeEntryData;
use App\Engine\Drivers\Enums\FileChangeType;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A file a driver run changed, as it is read back: its path, the path it moved from, what happened to it, its counts and
 * its changed lines.
 */
#[TypeScript]
#[MapInputName(SnakeCaseMapper::class)]
final class DriverRunFileChangeResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $path
     * @param  Option<string>  $movedFrom
     * @param  FileChangeType  $type
     * @param  int  $added
     * @param  int  $removed
     * @param  list<FileChangeEntryData>  $entries
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $path,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $movedFrom,
        public readonly FileChangeType $type,
        public readonly int $added,
        public readonly int $removed,
        #[DataCollectionOf(FileChangeEntryData::class)]
        public readonly array $entries,
    ) {}
}
