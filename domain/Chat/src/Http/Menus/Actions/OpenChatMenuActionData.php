<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Menus\Actions;

use App\Engine\Options\Option;
use App\Http\Menus\Actions\MenuActionData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Opens a chat over the page the viewer is on, or the list to choose one from.
 */
#[TypeScript]
final class OpenChatMenuActionData extends MenuActionData
{
    /**
     * The typename.
     */
    public const string TYPENAME = 'chat.open-chat';

    /**
     * @param  Option<string>  $chat  the id of the chat; none for the list
     */
    public function __construct(public readonly Option $chat) {}
}
