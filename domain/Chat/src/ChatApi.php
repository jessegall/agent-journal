<?php

declare(strict_types=1);

namespace Domain\Chat;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\DomainApi;
use Domain\Chat\Commands\DockRecord\DockRecordCommand;
use Domain\Chat\Docking\Contracts\Dockable;
use Domain\Chat\Models\DockItem;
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
}
