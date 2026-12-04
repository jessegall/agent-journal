<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Menus;

use App\Http\Navigation\Declarations\RecordMenuChoice;
use App\Http\Navigation\Layout\Data\MenuDialogData;
use App\Http\Pages\Resolver;

/**
 * Reply opens the chat's reply to the message.
 *
 * @extends Resolver<RecordMenuChoice>
 */
final class MessageReplyChoiceResolver extends Resolver
{
    public function resolve(): RecordMenuChoice
    {
        return new RecordMenuChoice(new MenuDialogData('chat.reply'));
    }
}
