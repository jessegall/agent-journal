<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Http;

use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\Commands\UpdateInbox\UpdateInboxCommand;
use Domain\Core\Inboxes\Resources\InboxResource;

/**
 * The forms of an inbox's reader: Write a message, Rename and Delete.
 */
final readonly class InboxFormFactory
{
    /**
     * The word on the Rename button.
     */
    public const string RENAME = 'Rename';

    /**
     * The form that writes a message to every member of the inbox.
     */
    public static function writeForm(InboxResource $inbox): CreationFormData
    {
        $url = ReaderActionAddress::of(CreateMessageCommand::class, $inbox->id);

        $fields = [CreationFieldData::multiline('body', __('inboxes.inbox_form.write_form.label'), __('inboxes.inbox_form.write_form.placeholder'))];

        return CreationFormData::of('inboxes.write', __('inboxes.inbox_form.write_form.title', ['label' => $inbox->label]), $fields, __('inboxes.inbox_form.write_form.submit'), $url);
    }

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
