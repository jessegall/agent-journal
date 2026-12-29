<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Menus\Actions;

use App\Http\Menus\Actions\PageMenuActionData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Deletes the message the menu is bound to, reading again only the messages of the conversation it stands in.
 */
#[TypeScript]
final class DeleteMessageMenuActionData extends PageMenuActionData
{
    public const string TYPENAME = 'chat.delete';
}
