<?php

declare(strict_types=1);

namespace Domain\Skills\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * When a skill is read, as its page shows and changes it.
 */
#[TypeScript]
final class SkillTriggersData extends JournalData
{
    /**
     * @param  list<SkillTriggerRowData>  $rows
     * @param  list<SkillTriggerRowData>  $original  the rows the journal ships, while one was changed or removed
     * @param  int  $version
     * @param  bool  $isAtStart  whether every agent reads it at the start of a session
     * @param  Option<string>  $saveHref  none while the skill cannot be changed
     * @param  Option<string>  $restoreHref  none while no shipped row is missing
     * @param  Option<string>  $undoHref  none unless the triggers were restored
     */
    public function __construct(
        #[DataCollectionOf(SkillTriggerRowData::class)]
        public readonly array $rows,
        #[DataCollectionOf(SkillTriggerRowData::class)]
        public readonly array $original,
        public readonly int $version,
        public readonly bool $isAtStart,
        public readonly Option $saveHref,
        public readonly Option $restoreHref,
        public readonly Option $undoHref,
    ) {}
}
