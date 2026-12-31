<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What one folder of a project holds, its folders first.
 */
#[TypeScript]
final class ProjectFolderData extends JournalData
{
    /**
     * @param  list<ProjectEntryData>  $entries
     * @param  bool  $isCut  whether the folder holds more than is given
     */
    public function __construct(
        #[DataCollectionOf(ProjectEntryData::class)]
        public readonly array $entries,
        public readonly bool $isCut,
    ) {}
}
