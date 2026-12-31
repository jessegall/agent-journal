<?php

declare(strict_types=1);

namespace Domain\Questions\Triggers;

use App\Engine\Triggers\Attributes\TriggeredOn;
use App\Engine\Triggers\Contracts\Trigger;
use App\Engine\Triggers\Data\OccurrenceConditionData;
use App\Enums\Icon;
use Domain\Questions\Events\QuestionCreated;

/**
 * A question is asked.
 */
#[TriggeredOn(
    'questions.created',
    QuestionCreated::class,
    'questions.triggers.happenings.created',
    Icon::Help,
    OccurrenceConditionData::class,
    'core.triggers.groups.other',
)]
final readonly class QuestionAsked implements Trigger {}
