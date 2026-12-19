<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Data;

use App\Http\Data\CreationFormData;
use App\Http\Data\RecordActionsData;
use Domain\Core\Inboxes\Commands\DeleteInbox\DeleteInboxCommand;
use Domain\Core\Inboxes\Commands\UpdateInbox\UpdateInboxCommand;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Resources\InboxResource;

/**
 * An inbox's actions in its list item's menu and on its reader, built from the model.
 */
final class InboxActionsData extends RecordActionsData
{
    /**
     * Renaming the inbox, then deleting it.
     */
    public static function fromInbox(Inbox $inbox): self
    {
        $resource = $inbox->asResource();

        return self::of([])
            ->withForm(__('inboxes.inbox_actions.rename'), self::renameForm($resource))
            ->withDelete(
                DeleteInboxCommand::class,
                $inbox->id,
                __('inboxes.inbox_actions.delete_question'),
                __('inboxes.inbox_actions.deleted'),
            );
    }

    /**
     * The form that gives the inbox another label, filled with its label.
     */
    private static function renameForm(InboxResource $inbox): CreationFormData
    {
        return CreationFormData::renameThrough($inbox->label, 'label', UpdateInboxCommand::class, $inbox->id);
    }
}
