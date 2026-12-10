<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\FinishChatRemoval;

use Domain\Chat\ChatCommand;

/**
 * Deletes the inboxes of a removed chat with their messages and uploads, once its agents' sessions stopped. Only the
 * job that finishes a chat's removal runs it.
 *
 * @extends ChatCommand<null>
 *
 * @deprecated
 */
final readonly class FinishChatRemovalCommand extends ChatCommand
{
    /**
     * @param  list<string>  $inboxIds
     */
    public function __construct(public array $inboxIds) {}
}
