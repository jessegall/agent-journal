<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Menus\Actions;

use App\Http\Data\PageActionData;
use App\Http\Menus\Actions\MenuActionData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Changes the pin on the viewer's chat tab.
 */
#[TypeScript]
final class SetChatTabPinActionData extends MenuActionData
{
    /**
     * The action type used by the chat menu.
     */
    public const string TYPENAME = 'chat.set-tab-pin';

    public function __construct(public readonly PageActionData $page, public readonly bool $isPinned) {}
}
