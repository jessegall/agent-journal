<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Triggers;

use App\Engine\Triggers\Attributes\TriggeredOn;
use App\Engine\Triggers\Contracts\Trigger;
use App\Engine\Triggers\Data\OccurrenceConditionData;
use App\Enums\Icon;
use Domain\Core\Inboxes\Events\MessageRead;

/**
 * A message is read in a chat.
 */
#[TriggeredOn(
    'message.read',
    MessageRead::class,
    'inboxes.triggers.happenings.read',
    Icon::Speech,
    OccurrenceConditionData::class,
    'core.triggers.groups.other',
)]
final readonly class MessageOpened implements Trigger {}
