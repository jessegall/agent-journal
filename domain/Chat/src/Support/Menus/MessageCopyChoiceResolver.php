<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Menus;

use App\Http\Navigation\Declarations\RecordMenuChoice;
use App\Http\Navigation\Layout\Data\MenuCopyData;
use App\Http\Pages\Resolver;

/**
 * Copy copies the message's text as shown.
 *
 * @extends Resolver<RecordMenuChoice>
 */
final class MessageCopyChoiceResolver extends Resolver
{
    public function resolve(): RecordMenuChoice
    {
        return new RecordMenuChoice(new MenuCopyData());
    }
}
