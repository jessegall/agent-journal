<?php

declare(strict_types=1);

namespace Domain\Questions\Triggers;

use App\Engine\Bus\Data\EventRouteData;
use App\Engine\Records\RecordReference;
use App\Engine\Triggers\Attributes\TriggeredOn;
use App\Engine\Triggers\Contracts\RoutedTrigger;
use App\Engine\Triggers\Data\TriggerConditionData;
use App\Enums\Icon;
use Domain\Questions\Data\ShownQuestionAnsweredConditionData;
use Domain\Questions\Events\QuestionAnswered;
use Domain\Questions\Support\QuestionAnsweredSource;
use Override;

/**
 * A question answered in the chat where it was shown.
 */
#[TriggeredOn(
    ShownQuestionAnsweredConditionData::KEY,
    QuestionAnswered::class,
    'questions.automation.answered',
    Icon::Help,
    ShownQuestionAnsweredConditionData::class,
    'core.triggers.groups.yours',
)]
final readonly class ShownQuestionAnswered implements RoutedTrigger
{
    public function __construct(private QuestionAnsweredSource $source) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function matchesRoute(EventRouteData $route, TriggerConditionData $condition): bool
    {
        return $condition instanceof ShownQuestionAnsweredConditionData
            && $route->subject->filter($condition->accepts(...))->isDefined();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reaches(RecordReference $place, RecordReference $subject): bool
    {
        return $this->source->reaches($place, $subject);
    }
}
