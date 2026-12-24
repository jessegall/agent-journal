<?php

declare(strict_types=1);

namespace Domain\Chat\Contracts;

use App\Engine\Options\Option;
use Domain\Chat\Data\MessageExtensionData;

/**
 * What another domain adds to the messages of a chat, such as the comments on their words.
 */
interface MessageExtension
{
    /**
     * What it adds to the messages of the chat; none when it adds nothing there.
     *
     * @param  string  $inboxId
     * @return Option<MessageExtensionData>
     */
    public function extensionIn(string $inboxId): Option;

    /**
     * The event groups that change it.
     *
     * @return list<class-string>
     */
    public function reloadSignals(): array;
}
