<?php

declare(strict_types=1);

namespace Domain\Skills\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use App\Engine\Triggers\Data\TriggerConditionData;

/**
 * One condition saved on a skill, with whom it holds for and whether the journal ships it.
 */
final class SavedTrigger extends JournalDto
{
    /**
     * @param  TriggerConditionData  $condition
     * @param  Option<string>  $onlyFor  the one agent it holds for; none for every agent
     * @param  bool  $isBuiltIn
     * @param  array<string, mixed>  $row  the row as it is saved
     */
    public function __construct(
        public readonly TriggerConditionData $condition,
        public readonly Option $onlyFor,
        public readonly bool $isBuiltIn,
        public readonly array $row,
    ) {}
}
