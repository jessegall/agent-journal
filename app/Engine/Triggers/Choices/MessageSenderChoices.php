<?php

declare(strict_types=1);

namespace App\Engine\Triggers\Choices;

use App\Engine\Triggers\Contracts\TriggerChoices;
use App\Engine\Triggers\Data\TriggerChoiceData;
use App\Engine\Triggers\Enums\MessageSender;
use Override;

/**
 * Whose messages can count.
 */
final readonly class MessageSenderChoices implements TriggerChoices
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function choices(): array
    {
        $each = array_map(self::choiceOf(...), MessageSender::cases());

        return [new TriggerChoiceData(__('core.triggers.senders.users_and_agents'), []), ...$each];
    }

    /**
     * The choice of one sender.
     */
    private static function choiceOf(MessageSender $sender): TriggerChoiceData
    {
        return new TriggerChoiceData(__("core.triggers.senders.{$sender->value}"), [$sender->value]);
    }
}
