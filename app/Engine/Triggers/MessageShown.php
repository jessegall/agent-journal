<?php

declare(strict_types=1);

namespace App\Engine\Triggers;

use App\Engine\Triggers\Attributes\TriggeredOn;
use App\Engine\Triggers\Contracts\ActorTrigger;
use App\Engine\Triggers\Data\MessageShownConditionData;
use App\Engine\Triggers\Data\TriggerConditionData;
use App\Engine\Triggers\Dto\MessageFacts;
use App\Engine\Triggers\Dto\TriggerFacts;
use App\Engine\Triggers\Events\WordsShown;
use App\Enums\Icon;
use Override;

/**
 * A message of some writer, or one with some feature, is shown to the actor.
 */
#[TriggeredOn(
    MessageShownConditionData::KEY,
    WordsShown::class,
    'core.triggers.message_shown',
    Icon::Speech,
    MessageShownConditionData::class,
    'core.triggers.groups.messages',
)]
final readonly class MessageShown implements ActorTrigger
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function matches(TriggerFacts $facts, TriggerConditionData $condition): bool
    {
        return $facts instanceof MessageFacts
            && $condition instanceof MessageShownConditionData
            && $condition->takes($facts->sender)
            && $facts->hasAllOf($condition->features);
    }
}
