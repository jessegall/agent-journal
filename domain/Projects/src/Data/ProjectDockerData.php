<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A project's own Docker as its dialog shows it: whether it is on, the disk its folders keep their Docker on and
 * each folder's Docker.
 */
#[TypeScript]
final class ProjectDockerData extends JournalData
{
    /**
     * @param  string  $note
     * @param  string  $diskLabel
     * @param  string  $disk
     * @param  list<DockerFolderData>  $folders
     * @param  string  $emptyNotice
     */
    public function __construct(
        public readonly string $note,
        public readonly string $diskLabel,
        public readonly string $disk,
        #[DataCollectionOf(DockerFolderData::class)]
        public readonly array $folders,
        public readonly string $emptyNotice,
    ) {}
}
