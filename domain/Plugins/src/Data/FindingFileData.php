<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One file with findings: how many it has of each rule, the first of them, and the task that is about it.
 */
#[TypeScript]
final class FindingFileData extends JournalData
{
    /**
     * @param  string  $path
     * @param  string  $folder
     * @param  int  $count
     * @param  string  $firstId
     * @param  list<FindingChoiceData>  $rules
     * @param  Option<FindingTaskData>  $task
     */
    public function __construct(
        public readonly string $path,
        public readonly string $folder,
        public readonly int $count,
        #[Ulid]
        public readonly string $firstId,
        #[DataCollectionOf(FindingChoiceData::class)]
        public readonly array $rules,
        public readonly Option $task,
    ) {}
}
