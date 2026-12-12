<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Http;

use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Enums\CreationFieldType;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\Commands\DeleteInbox\DeleteInboxCommand;
use Domain\Core\Inboxes\Commands\UpdateInbox\UpdateInboxCommand;
use Domain\Core\Inboxes\Resources\InboxResource;

/**
 * The forms of an inbox's reader: Write a message, Rename and Delete.
 */
final readonly class InboxFormFactory
{
    /**
     * The word on the Write button.
     */
    public const string WRITE = 'Write a message';

    /**
     * The word on the Rename button.
     */
    public const string RENAME = 'Rename';

    /**
     * The word on the Delete button.
     */
    public const string DELETE = 'Delete';

    /**
     * The form that writes a message to every member of the inbox.
     */
    public static function writeForm(InboxResource $inbox): CreationFormData
    {
        $url = ReaderActionAddress::of(CreateMessageCommand::class, $inbox->id);
        $fields = [new CreationFieldData('body', 'Message', CreationFieldType::Multiline, 'Write to the inbox')];

        return CreationFormData::of('inboxes.write', "Write to {$inbox->label}", $fields, 'Send', $url);
    }

    /**
     * The form that gives the inbox another label, filled with its label.
     */
    public static function renameForm(InboxResource $inbox): CreationFormData
    {
        $url = ReaderActionAddress::of(UpdateInboxCommand::class, $inbox->id);

        return CreationFormData::rename('inboxes.rename', $inbox->label, 'label', $url);
    }

    /**
     * The form that deletes the inbox with its messages.
     */
    public static function deleteForm(InboxResource $inbox): CreationFormData
    {
        $url = ReaderActionAddress::of(DeleteInboxCommand::class, $inbox->id, [
            'after' => route('inboxes.index', absolute: false),
            'notice' => $inbox->deletedNotice(),
        ]);

        return CreationFormData::confirm('inboxes.delete', "Delete {$inbox->label}", self::DELETE, $url);
    }
}
