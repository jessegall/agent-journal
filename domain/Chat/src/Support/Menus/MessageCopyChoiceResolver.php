<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Menus;

use App\Deprecated\Http\Navigation\Declarations\RecordMenuChoice;
use App\Deprecated\Http\Navigation\Layout\Data\MenuCopyData;
use App\Deprecated\Support\Resolver\AbstractResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * Copy copies the message's text as shown.
 *
 * @extends AbstractResolver<RecordMenuChoice>
 *
 * @deprecated
 */
#[Scoped]
final class MessageCopyChoiceResolver extends AbstractResolver
{
    protected function resolveValue(): RecordMenuChoice
    {
        return new RecordMenuChoice(new MenuCopyData());
    }
}
