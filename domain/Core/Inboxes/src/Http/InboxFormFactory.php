<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Http;

use App\Http\Data\CreationFormData;
use Domain\Core\Inboxes\Commands\UpdateInbox\UpdateInboxCommand;
use Domain\Core\Inboxes\Resources\InboxResource;

/**
 * The forms of an inbox's reader: Rename and Delete.
 */
final readonly class InboxFormFactory
{
    /**
     * The word on the Rename button.
     */
    public const string RENAME = 'Rename';

    /**
     * The form that gives the inbox another label, filled with its label.
     */
    public static function renameForm(InboxResource $inbox): CreationFormData
    {
        return CreationFormData::renameThrough(
            'inboxes.rename',
            $inbox->label,
            'label',
            UpdateInboxCommand::class,
            $inbox->id,
        );
    }
}
