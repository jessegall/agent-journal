<?php

declare(strict_types=1);

namespace App\Engine\Triggers;

use App\Engine\Triggers\Attributes\TriggeredOn;
use App\Engine\Triggers\Contracts\ActorTrigger;
use App\Engine\Triggers\Contracts\HasWiderTrigger;
use App\Engine\Triggers\Data\MessageWordConditionData;
use App\Engine\Triggers\Data\TriggerConditionData;
use App\Engine\Triggers\Dto\MessageFacts;
use App\Engine\Triggers\Dto\TriggerFacts;
use App\Engine\Triggers\Events\WordsShown;
use App\Enums\Icon;
use Override;

/**
 * A message with one of some words is shown to the actor.
 */
#[TriggeredOn(
    MessageWordConditionData::KEY,
    WordsShown::class,
    'core.triggers.message_word',
    Icon::Speech,
    MessageWordConditionData::class,
    'core.triggers.groups.messages',
)]
final readonly class MessageWord implements ActorTrigger, HasWiderTrigger
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function matches(TriggerFacts $facts, TriggerConditionData $condition): bool
    {
        return $facts instanceof MessageFacts
            && $condition instanceof MessageWordConditionData
            && $condition->takes($facts->sender)
            && $facts->hasAllOf($condition->features)
            && $facts->hasOneOf($condition->words);
    }
}
