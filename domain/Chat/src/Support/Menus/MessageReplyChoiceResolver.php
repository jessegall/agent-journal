<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Menus;

use App\Http\Navigation\Declarations\RecordMenuChoice;
use App\Http\Navigation\Layout\Data\MenuDialogData;
use App\Http\Pages\Resolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reply opens the chat's reply to the message.
 *
 * @extends Resolver<RecordMenuChoice>
 */
#[Scoped]
final class MessageReplyChoiceResolver extends Resolver
{
    protected function resolveValue(): RecordMenuChoice
    {
        return new RecordMenuChoice(new MenuDialogData('chat.reply'));
    }
}
