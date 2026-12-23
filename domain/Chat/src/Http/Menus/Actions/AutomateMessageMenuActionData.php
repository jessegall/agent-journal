<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Menus\Actions;

use App\Http\Menus\Actions\MenuActionData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Opens a new automation with the words of the message the menu is bound to.
 */
#[TypeScript]
final class AutomateMessageMenuActionData extends MenuActionData
{
    public const string TYPENAME = 'chat.automate-message';

    public function __construct(public readonly string $phrase) {}
}
