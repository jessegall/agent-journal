<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Data;

use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * An inbox as an item of its list, built from the model.
 */
final class InboxListItemData extends ListPageItemData
{
    /**
     * An inbox as an item of the inboxes list, linking to its page.
     */
    public static function fromInbox(Inbox $inbox): ListPageItemData
    {
        $item = self::of($inbox->id, $inbox->label, Icon::Speech, route('inboxes.show', $inbox->id));

        return $item->naming($inbox->isNaming());
    }
}
