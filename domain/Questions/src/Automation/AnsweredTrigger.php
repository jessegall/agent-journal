<?php

declare(strict_types=1);

namespace Domain\Questions\Automation;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use App\Enums\Icon;
use Domain\Automation\Attributes\TriggeredOn;
use Domain\Automation\AutomationDomain;
use Domain\Automation\Contracts\Trigger;
use Domain\Automation\Data\EventTriggerData;
use Domain\Automation\Data\OccurrenceData;
use Domain\Questions\Support\QuestionAnsweredSource;
use Override;

/**
 * A question answered in the chat where it was shown.
 */
#[RequiresOptionalDomain(AutomationDomain::class)]
#[TriggeredOn('questions.answered', QuestionAnsweredSource::class)]
final readonly class AnsweredTrigger implements Trigger
{
    public function __construct(private QuestionAnsweredSource $source) {}

    #[Override]
    public function label(): string
    {
        return __('questions.automation.answered');
    }

    #[Override]
    public function icon(): Icon
    {
        return Icon::Help;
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
