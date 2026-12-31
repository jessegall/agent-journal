<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One finding opened in the code of its file, with its position among the others and every finding of the file.
 */
#[TypeScript]
final class OpenFindingData extends JournalData
{
    /**
     * @param  string  $id
     * @param  string  $path
     * @param  int  $line
     * @param  bool  $isNew
     * @param  Option<string>  $text  what the check says or shows of the finding
     * @param  FindingRuleData  $rule
     * @param  int  $position
     * @param  int  $count
     * @param  Option<string>  $previousId
     * @param  Option<string>  $nextId
     * @param  Option<string>  $nextFileId
     * @param  list<FindingMarkData>  $marks
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $path,
        public readonly int $line,
        public readonly bool $isNew,
        public readonly Option $text,
        public readonly FindingRuleData $rule,
        public readonly int $position,
        public readonly int $count,
        public readonly Option $previousId,
        public readonly Option $nextId,
        public readonly Option $nextFileId,
        #[DataCollectionOf(FindingMarkData::class)]
        public readonly array $marks,
    ) {}
}
