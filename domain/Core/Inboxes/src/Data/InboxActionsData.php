<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Data;

use App\Http\Data\RecordActionsData;
use Domain\Core\Inboxes\Commands\DeleteInbox\DeleteInboxCommand;
use Domain\Core\Inboxes\Http\InboxFormFactory;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * An inbox's actions in its list item's menu and on its reader, built from the model.
 */
final class InboxActionsData extends RecordActionsData
{
    private const string DELETE_QUESTION = 'Delete this inbox?';

    private const string DELETED = 'Inbox deleted.';

    /**
     * Writing to the inbox and renaming it, then deleting it.
     */
    public static function fromInbox(Inbox $inbox): self
    {
        $resource = $inbox->asResource();

        return self::of([])
            ->withPrimaryForm(InboxFormFactory::WRITE, InboxFormFactory::writeForm($resource))
            ->withForm(InboxFormFactory::RENAME, InboxFormFactory::renameForm($resource))
            ->withDelete(DeleteInboxCommand::class, $inbox->id, self::DELETE_QUESTION, self::DELETED);
    }
}
