<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\FinishChatRemoval;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Attributes\HandledBy;
use App\Bus\Enums\CommandEntry;
use Domain\Chat\ChatCommand;

/**
 * Deletes the inboxes of a removed chat with their messages and uploads, once its agents' sessions stopped. Only the
 * job that finishes a chat's removal runs it.
 *
 * @extends ChatCommand<null>
 */
#[HandledBy(FinishChatRemovalHandler::class)]
#[CommandEntryAttribute(CommandEntry::EngineCleanup, 'chat removal')]
final readonly class FinishChatRemovalCommand extends ChatCommand
{
    /**
     * @param  list<string>  $inboxIds
     * @param  list<string>  $agentIds
     */
    public function __construct(public array $inboxIds, public array $agentIds) {}
}
