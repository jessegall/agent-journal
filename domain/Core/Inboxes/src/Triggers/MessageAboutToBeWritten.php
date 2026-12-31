<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Triggers;

use App\Engine\Triggers\Attributes\TriggeredOn;
use App\Engine\Triggers\Contracts\Trigger;
use App\Engine\Triggers\Data\OccurrenceConditionData;
use App\Enums\Icon;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;

/**
 * A user's message is about to be written.
 */
#[TriggeredOn(
    'message.create_requested',
    CreateMessageCommand::class,
    'inboxes.triggers.happenings.create_requested',
    Icon::Speech,
    OccurrenceConditionData::class,
    'core.triggers.groups.other',
)]
final readonly class MessageAboutToBeWritten implements Trigger {}
