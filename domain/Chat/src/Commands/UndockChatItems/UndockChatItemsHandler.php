<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\UndockChatItems;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Chat\Data\UndockItemsData;
use Domain\Chat\Models\DockItem;
use Domain\Core\Inboxes\Contracts\InboxContract;

#[Handles(UndockChatItemsCommand::class)]
final readonly class UndockChatItemsHandler extends CommandHandler
{
    /**
     * Closes the cards the data names that are open in the chat, and gives them back.
     *
     * @param  UndockChatItemsCommand  $command
     * @param  InboxContract  $inbox
     * @param  UndockItemsData  $data
     * @return list<DockItem>
     */
    public function handle(UndockChatItemsCommand $command, UndockItemsData $data): array
    {
        $items = DockItem::query()
            ->openIn($command->inboxId)
            ->whereKey(array_keys($data->versions))
            ->get()
            ->values()
            ->all();

        foreach ($items as $item) {
            $item->closeWithOthers($data);
        }

        return $items;
    }
}
