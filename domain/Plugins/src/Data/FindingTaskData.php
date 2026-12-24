<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Domain\Plugins\Dto\FindingTaskMark;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The task that is about a file with findings: its number, who has it and its page.
 */
#[TypeScript]
final class FindingTaskData extends JournalData
{
    /**
     * @param  int  $number
     * @param  Option<string>  $holder
     * @param  Option<string>  $href
     */
    public function __construct(
        public readonly int $number,
        public readonly Option $holder,
        public readonly Option $href,
    ) {}

    /**
     * The task as a file with findings shows it.
     */
    public static function fromFindingTaskMark(FindingTaskMark $mark): self
    {
        return self::from([
            'number' => $mark->number,
            'holder' => $mark->holder,
            'href' => $mark->href,
        ]);
    }
}
