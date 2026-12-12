<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Data;

use App\Http\Data\PageActionData;
use App\Http\Data\RecordActionsData;
use Domain\Core\Inboxes\Commands\DeleteInbox\DeleteInboxCommand;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * A inbox's actions, in its list item's menu, built from the model.
 */
final class InboxActionsData extends RecordActionsData
{
    private const string DELETE_LABEL = 'Delete';

    private const string DELETE_QUESTION = 'Delete this inbox?';

    private const string DELETED = 'Inbox deleted.';

    /**
     * Deleting the inbox, once it is confirmed.
     */
    public static function fromInbox(Inbox $inbox): self
    {
        $delete = PageActionData::deleteThrough(
            self::DELETE_LABEL,
            DeleteInboxCommand::class,
            $inbox->id,
            self::DELETE_QUESTION,
            self::DELETED,
        );

        return self::of([$delete]);
    }
}
