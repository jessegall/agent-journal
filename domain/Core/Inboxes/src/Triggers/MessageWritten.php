<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Triggers;

use App\Engine\Triggers\Attributes\TriggeredOn;
use App\Engine\Triggers\Contracts\Trigger;
use App\Engine\Triggers\Data\OccurrenceConditionData;
use App\Enums\Icon;
use Domain\Core\Inboxes\Events\MessageCreated;

/**
 * A message is written in a chat.
 */
#[TriggeredOn(
    'message.created',
    MessageCreated::class,
    'inboxes.triggers.happenings.created',
    Icon::Speech,
    OccurrenceConditionData::class,
    'core.triggers.groups.other',
)]
final readonly class MessageWritten implements Trigger {}
