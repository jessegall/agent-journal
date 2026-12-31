<?php

declare(strict_types=1);

namespace Domain\Questions\Triggers;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Triggers\Attributes\TriggeredOn;
use App\Engine\Triggers\Contracts\ActorSource;
use App\Engine\Triggers\Contracts\ActorTrigger;
use App\Engine\Triggers\Contracts\HasWiderTrigger;
use App\Engine\Triggers\Data\TriggerConditionData;
use App\Engine\Triggers\Dto\TriggerFacts;
use App\Enums\Icon;
use Domain\Questions\Data\QuestionAnsweredConditionData;
use Domain\Questions\Events\QuestionAnswered;
use Override;

/**
 * A question the agent asked got its answer.
 */
#[TriggeredOn(
    QuestionAnsweredConditionData::KEY,
    QuestionAnswered::class,
    'questions.triggers.answered',
    Icon::Help,
    QuestionAnsweredConditionData::class,
    'core.triggers.groups.yours',
)]
final readonly class OwnQuestionAnswered implements ActorSource, ActorTrigger, HasWiderTrigger
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function factsFor(BusMessage $event): iterable
    {
        if ($event instanceof QuestionAnswered) {
            yield new AnsweredQuestionFacts($event->actorId);
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function matches(TriggerFacts $facts, TriggerConditionData $condition): bool
    {
        return $facts instanceof AnsweredQuestionFacts && $condition instanceof QuestionAnsweredConditionData;
    }
}
