<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Menus\Actions;

use App\Http\Menus\Actions\MenuActionData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Opens the search in the chat the viewer is on.
 */
#[TypeScript]
final class SearchChatMenuActionData extends MenuActionData
{
    public const string TYPENAME = 'chat.search';
}
