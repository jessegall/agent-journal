<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Chat\Models\DockItem;
use Override;

/**
 * A request about one card docked in the chat the address names.
 */
final class ChatDockItemRequest extends RecordRequest
{
    /**
     * The card the address names, open in the chat; not found when it is closed or docked in another chat.
     */
    #[Override]
    public function record(): DockItem
    {
        $inboxId = (string) $this->route('inbox');

        return DockItem::query()->openIn($inboxId)->findOrFail($this->recordId());
    }

    /**
     * The route value that holds the docked card's id.
     */
    #[Override]
    protected function routeParameter(): string
    {
        return 'dock';
    }
}
