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
    /**
     * Writing to the inbox and renaming it, then deleting it.
     */
    public static function fromInbox(Inbox $inbox): self
    {
        $resource = $inbox->asResource();

        return self::of([])
            ->withPrimaryForm(__('inboxes.inbox_form.write'), InboxFormFactory::writeForm($resource))
            ->withForm(InboxFormFactory::RENAME, InboxFormFactory::renameForm($resource))
            ->withDelete(DeleteInboxCommand::class, $inbox->id, __('inboxes.inbox_actions.delete_question'), __('inboxes.inbox_actions.deleted'));
    }
}
