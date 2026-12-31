<?php

declare(strict_types=1);

namespace Domain\Artifacts\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Optional;

/**
 * What a version of an artifact holds, as an agent reads it.
 */
final class ArtifactContentData extends JournalData
{
    /**
     * @param  string  $id
     * @param  int  $number
     * @param  string  $type
     * @param  string  $title
     * @param  int  $version
     * @param  int  $newestVersion
     * @param  list<ContentFileData>  $files
     * @param  list<ContentScreenData>  $screens
     * @param  DrawnSystemData|string|Optional  $designSystem
     * @param  string|Optional  $note
     * @param  list<FileTextData>|Optional  $textsOfFiles
     */
    public function __construct(
        public readonly string $id,
        public readonly int $number,
        public readonly string $type,
        public readonly string $title,
        public readonly int $version,
        public readonly int $newestVersion,
        #[DataCollectionOf(ContentFileData::class)]
        public readonly array $files,
        #[DataCollectionOf(ContentScreenData::class)]
        public readonly array $screens,
        public readonly DrawnSystemData|string|Optional $designSystem,
        public readonly string|Optional $note,
        public readonly array|Optional $textsOfFiles,
    ) {}
}
