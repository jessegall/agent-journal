<?php

declare(strict_types=1);

namespace Tests\Fixtures\Triggers;

use App\Engine\Triggers\Attributes\TriggeredOn;
use App\Engine\Triggers\Contracts\Trigger;
use App\Engine\Triggers\Data\MessageWordConditionData;
use App\Engine\Triggers\Events\WordsShown;
use App\Enums\Icon;

/**
 * A trigger under a key another one has, on the event of the message words.
 */
#[TriggeredOn('fixture.twice', WordsShown::class, 'core.triggers.message_word', Icon::Speech, MessageWordConditionData::class)]
final readonly class FirstTrigger implements Trigger {}
