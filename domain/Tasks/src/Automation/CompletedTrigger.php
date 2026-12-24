<?php

declare(strict_types=1);

namespace Domain\Tasks\Automation;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use App\Enums\Icon;
use Domain\Automation\Attributes\TriggeredOn;
use Domain\Automation\AutomationDomain;
use Domain\Automation\Contracts\Trigger;
use Domain\Automation\Data\EventTriggerData;
use Domain\Automation\Data\OccurrenceData;
use Domain\Tasks\Support\TaskEndedSource;
use Override;

/**
 * A task completed in a chat linked to it.
 */
#[RequiresOptionalDomain(AutomationDomain::class)]
#[TriggeredOn('tasks.completed', TaskEndedSource::class)]
final readonly class CompletedTrigger implements Trigger
{
    public function __construct(private TaskEndedSource $source) {}

    #[Override]
    public function label(): string
    {
        return __('tasks.automation.completed');
    }

    #[Override]
    public function icon(): Icon
    {
        return Icon::Todos;
    }

    #[Override]
    public function matches(OccurrenceData $occurrence, EventTriggerData $condition): bool
    {
        return $occurrence->subject->filter($condition->accepts(...))->isDefined();
    }

    #[Override]
    public function reaches(RecordReference $place, RecordReference $subject): bool
    {
        return $this->source->reaches($place, $subject);
    }
}
