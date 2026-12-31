<?php

declare(strict_types=1);

namespace App\Engine\Triggers\Choices;

use App\Engine\Drivers\Contracts\ToolIndex;
use App\Engine\Triggers\BeforeJournalTool;
use App\Engine\Triggers\Contracts\TriggerChoices;
use App\Engine\Triggers\Data\TriggerChoiceData;
use App\Engine\Triggers\JournalToolWords;
use Override;

/**
 * The tools of the journal that can be held back.
 */
final readonly class JournalToolChoices implements TriggerChoices
{
    public function __construct(private ToolIndex $tools) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function choices(): array
    {
        $held = array_filter($this->tools->names(), static fn (string $tool): bool => ! BeforeJournalTool::isFree($tool));

        return array_values(array_map(self::choiceOf(...), $held));
    }

    /**
     * The choice of one tool.
     */
    private static function choiceOf(string $tool): TriggerChoiceData
    {
        return new TriggerChoiceData(JournalToolWords::of($tool), [$tool]);
    }
}
