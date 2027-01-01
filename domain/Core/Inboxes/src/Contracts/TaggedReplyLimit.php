<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Contracts;

/**
 * What another domain adds that limits where the words of a reply tag may go.
 */
interface TaggedReplyLimit
{
    /**
     * Whether words of the agent with a reply tag may go to the inbox.
     */
    public function allows(string $writerId, string $inboxId): bool;
}
