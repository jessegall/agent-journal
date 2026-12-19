<?php

declare(strict_types=1);

namespace Domain\Chat\Http;

use App\Engine\Options\Option;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\CreationOptionData;
use App\Http\Data\DialogReferenceData;
use Domain\Chat\Commands\CreateDockItem\CreateDockItemCommand;

/**
 * The form that docks a record in one of the viewer's chats.
 */
final class DockForm
{
    /**
     * The form for the record, with one chat to choose, the first chosen.
     *
     * @param  string  $record
     * @param  non-empty-list<CreationOptionData>  $chats
     * @return CreationFormData
     */
    public static function forRecord(string $record, array $chats): CreationFormData
    {
        $url = ReaderActionAddress::withoutRecord(CreateDockItemCommand::class, ['record' => $record]);
        $label = __('chat.dock_form.label');
        $firstChat = $chats[0]->value;
        $dialog = DialogReferenceData::to(CreateDockItemCommand::class);

        $chat = CreationFieldData::choice('inbox', __('chat.dock_form.chat_label'), $chats, Option::fromValue($firstChat));

        return CreationFormData::of($dialog, $label, [$chat], $label, $url);
    }
}
