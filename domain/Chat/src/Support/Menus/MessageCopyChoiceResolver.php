<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Menus;

use App\Http\Navigation\Declarations\RecordMenuChoice;
use App\Http\Navigation\Layout\Data\MenuCopyData;
use App\Http\Pages\Resolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * Copy copies the message's text as shown.
 *
 * @extends Resolver<RecordMenuChoice>
 */
#[Scoped]
final class MessageCopyChoiceResolver extends Resolver
{
    protected function resolveValue(): RecordMenuChoice
    {
        return new RecordMenuChoice(new MenuCopyData());
    }
}
