<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Menus\Actions;

use App\Http\Menus\Actions\MenuActionData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Opens a new chat with the words someone typed as its first message, not sent yet.
 */
#[TypeScript]
final class NewChatMenuActionData extends MenuActionData
{
    public const string TYPENAME = 'chat.new-chat';

    public function __construct(public readonly string $href) {}
}
