<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Menus;

use App\Deprecated\Http\Navigation\Declarations\RecordMenuChoice;
use App\Deprecated\Http\Navigation\Layout\Data\MenuDialogData;
use App\Deprecated\Support\Resolver\AbstractResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reply opens the chat's reply to the message.
 *
 * @extends AbstractResolver<RecordMenuChoice>
 *
 * @deprecated
 */
#[Scoped]
final class MessageReplyChoiceResolver extends AbstractResolver
{
    protected function resolveValue(): RecordMenuChoice
    {
        return new RecordMenuChoice(new MenuDialogData('chat.reply'));
    }
}
