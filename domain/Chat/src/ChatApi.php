<?php

declare(strict_types=1);

namespace Domain\Chat;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\DomainApi;
use App\Engine\Records\RecordReference;
use Domain\Chat\Commands\CloseDockItems\CloseDockItemsCommand;
use Domain\Chat\Commands\CreateChat\CreateChatCommand;
use Domain\Chat\Commands\DockRecord\DockRecordCommand;
use Domain\Chat\Data\CloseDockItemsData;
use Domain\Chat\Data\CreateChatData;
use Domain\Chat\Docking\Contracts\Dockable;
use Domain\Chat\Models\DockItem;
use Domain\Core\Inboxes\Resources\InboxResource;
use PhpOption\Option;

/**
 * What other domains do with Chat: dock their own records in a chat.
 */
final readonly class ChatApi implements DomainApi
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Docks the dockable's record in the chat; none when it was docked there before or there is no room.
     *
     * @param  string  $inboxId
     * @param  Dockable  $dockable
     * @return Option<DockItem>
     */
    public function dock(string $inboxId, Dockable $dockable): Option
    {
        return $this->commands->dispatch(new DockRecordCommand($inboxId, $dockable));
    }

    /**
     * Closes every card of the record in every chat.
     *
     * @param  RecordReference  $record
     * @return void
     */
    public function closeDock(RecordReference $record): void
    {
        $this->commands->dispatch(new CloseDockItemsCommand($record->toText(), CloseDockItemsData::now()));
    }

    /**
     * Creates a chat with a new agent on the account, and gives back its inbox.
     *
     * @param  string  $accountId
     * @param  CreateChatData  $data
     * @param  Option<string>  $projectId  the project the agent works in; none for a chat without one
     * @param  Option<string>  $profileId  the profile the agent works by; none for an agent without one
     * @param  Option<RecordReference>  $subject  the record the chat is about, which its agent is told; none for any other chat
     * @return InboxResource
     */
    public function createChat(
        string $accountId,
        CreateChatData $data,
        Option $projectId,
        Option $profileId,
        Option $subject,
    ): InboxResource {
        return $this->commands->dispatch(new CreateChatCommand($accountId, $data, $projectId, $profileId, $subject));
    }
}
