<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Menus;

use App\Http\Navigation\Declarations\RecordMenuChoice;
use App\Http\Navigation\Layout\Data\MenuDialogData;
use App\Support\Resolver\AbstractResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * React opens the chat's reaction choice for the message.
 *
 * @extends AbstractResolver<RecordMenuChoice>
 *
 * @deprecated
 */
#[Scoped]
final class MessageReactChoiceResolver extends AbstractResolver
{
    protected function resolveValue(): RecordMenuChoice
    {
        return new RecordMenuChoice(new MenuDialogData('chat.react'));
    }
}
